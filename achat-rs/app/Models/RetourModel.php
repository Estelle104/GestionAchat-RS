<?php

namespace App\Models;

use CodeIgniter\Model;

class RetourModel extends Model
{
    protected $table = 'retours';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['id_reception', 'id_etat', 'date_retour'];

    /** @var list<string> */
    private array $errors = [];

    /** @return list<string> */
    public function getErrors(): array
    {
        return $this->errors;
    }

    public function getStateId(string $label): ?int
    {
        $row = $this->db->table('etat_global')->select('id')
            ->where('LOWER(libelle) = ' . $this->db->escape(mb_strtolower(trim($label))), null, false)
            ->get()->getRowArray();
        return $row === null ? null : (int) $row['id'];
    }

    /** @return list<array<string,mixed>> */
    public function getForDelivery(int $livraisonId): array
    {
        return $this->db->table('retours r')
            ->select('r.*')
            ->join('receptions rec', 'rec.id = r.id_reception')
            ->where('rec.id_livraison', $livraisonId)
            ->orderBy('r.id', 'DESC')->get()->getResultArray();
    }

    /** @return array{retour: array<string,mixed>, lignes: list<array<string,mixed>>}|null */
    public function getReturnSheet(int $retourId): ?array
    {
        $retour = $this->db->table('retours')
            ->select('retours.id, retours.id_reception, retours.date_retour, etat_global.libelle AS etat')
            ->join('etat_global', 'etat_global.id = retours.id_etat')
            ->where('retours.id', $retourId)->get()->getRowArray();
        if ($retour === null) return null;

        $lignes = $this->db->table('retours_filles rf')
            ->select('rf.id, rf.qte_retour, rfd.id AS id_detail, rfd.quantite AS qte_detail, p.libelle AS produit, et.libelle AS etat_detail, a.libelle AS anomalie')
            ->join('receptions_filles_details rfd', 'rfd.id = rf.id_reception_fille_details')
            ->join('receptions_filles rff', 'rff.id = rfd.id_reception_fille')
            ->join('livraisons_filles lf', 'lf.id = rff.id_livraison_fille')
            ->join('bons_commandes_filles bcf', 'bcf.id = lf.id_bon_commande_fille')
            ->join('proformas_filles pf', 'pf.id = bcf.id_proforma_fille')
            ->join('demandes_filles df', 'df.id = pf.id_demande_fille')
            ->join('produits p', 'p.id = df.id_produit')
            ->join('etat_global et', 'et.id = rfd.id_etat')
            ->join('anomalies a', 'a.id = rfd.id_anomalie', 'left')
            ->where('rf.id_retour', $retourId)->orderBy('rf.id')->get()->getResultArray();
        return ['retour' => $retour, 'lignes' => $lignes];
    }

    /** @return list<array<string,mixed>> */
    public function getReturnableDetails(int $receptionId): array
    {
        return $this->db->query(
            'SELECT d.id, d.quantite, d.id_etat, d.id_anomalie, e.libelle AS etat_detail, a.libelle AS anomalie,
                    p.libelle AS produit,
                    d.quantite - COALESCE((SELECT SUM(rf.qte_retour) FROM retours_filles rf JOIN retours r ON r.id = rf.id_retour WHERE rf.id_reception_fille_details = d.id AND LOWER((SELECT libelle FROM etat_global WHERE id = r.id_etat)) IN (\'créé\', \'validé\', \'approuvé\')), 0) AS qte_retournable
             FROM receptions_filles_details d
             JOIN receptions_filles f ON f.id = d.id_reception_fille
             JOIN livraisons_filles lf ON lf.id = f.id_livraison_fille
             JOIN bons_commandes_filles bcf ON bcf.id = lf.id_bon_commande_fille
             JOIN proformas_filles pf ON pf.id = bcf.id_proforma_fille
             JOIN demandes_filles df ON df.id = pf.id_demande_fille
             JOIN produits p ON p.id = df.id_produit
             JOIN etat_global e ON e.id = d.id_etat
             LEFT JOIN anomalies a ON a.id = d.id_anomalie
             WHERE f.id_reception = ? AND d.id_anomalie IS NOT NULL
             ORDER BY d.id', [$receptionId])->getResultArray();
    }

    public function createReturn(int $receptionId, array $lines): int|false
    {
        $this->errors = [];
        $created = $this->getStateId('Créé');
        if ($created === null) { $this->errors[] = 'L’état « Créé » doit être configuré.'; return false; }
        if ($this->db->table('receptions')->where('id', $receptionId)->countAllResults() !== 1) { $this->errors[] = 'La réception est introuvable.'; return false; }
        $available = [];
        foreach ($this->getReturnableDetails($receptionId) as $detail) $available[(int) $detail['id']] = (float) $detail['qte_retournable'];
        $valid = [];
        foreach ($lines as $detailId => $line) {
            if (!is_array($line) || empty($line['selection'])) continue;
            if (!isset($available[(int) $detailId])) continue;
            $qty = (float) ($line['qte_retour'] ?? 0);
            if ($qty <= 0 || $qty > $available[(int) $detailId] + 0.0005) { $this->errors[] = 'Une quantité de retour est invalide ou dépasse la quantité disponible.'; return false; }
            $valid[] = ['id_reception_fille_details' => (int) $detailId, 'qte_retour' => $qty];
        }
        if ($valid === []) { $this->errors[] = 'Sélectionnez au moins un produit à retourner.'; return false; }
        $this->db->transBegin();
        try {
            $this->insert(['id_reception' => $receptionId, 'id_etat' => $created, 'date_retour' => date('Y-m-d H:i:s')]);
            $returnId = (int) $this->getInsertID();
            foreach ($valid as $line) $this->db->table('retours_filles')->insert(['id_retour' => $returnId] + $line);
            if ($this->db->transStatus() === false) throw new \RuntimeException();
            $this->db->transCommit(); return $returnId;
        } catch (\Throwable) { $this->db->transRollback(); $this->errors[] = 'Le retour n’a pas pu être enregistré.'; return false; }
    }

    public function validateReturn(int $retourId): bool
    {
        $this->errors = [];
        $validated = $this->getStateId('Validé') ?? $this->getStateId('Approuvé');
        $sortie = $this->db->table('types_mouvements')->select('id')->where('LOWER(libelle)', 'sortie')->get()->getRowArray();
        if ($validated === null || $sortie === null) { $this->errors[] = 'Les états ou le mouvement « Sortie » doivent être configurés.'; return false; }
        $sheet = $this->getReturnSheet($retourId);
        if ($sheet === null || !in_array(mb_strtolower($sheet['retour']['etat']), ['créé', 'créée'], true)) { $this->errors[] = 'Ce retour est introuvable ou déjà validé.'; return false; }
        $this->db->transBegin();
        try {
            foreach ($sheet['lignes'] as $line) {
                $detail = $this->db->table('receptions_filles_details d')->select('d.id, d.id_etat, f.id as id_reception_fille, f.id_reception, lf.id_bon_commande_fille, df.id_produit')->join('receptions_filles f', 'f.id=d.id_reception_fille')->join('livraisons_filles lf', 'lf.id=f.id_livraison_fille')->join('bons_commandes_filles bcf', 'bcf.id=lf.id_bon_commande_fille')->join('proformas_filles pf', 'pf.id=bcf.id_proforma_fille')->join('demandes_filles df', 'df.id=pf.id_demande_fille')->where('d.id', $line['id_detail'])->get()->getRowArray();
                if ($detail === null) throw new \RuntimeException();
                $hasInbound = $this->db->table('mouvements_stocks ms')
                    ->join('stocks s', 's.id = ms.id_stock')
                    ->where('s.id_produit', $detail['id_produit'])
                    ->where('s.id_etat', $detail['id_etat'])
                    ->where('ms.commentaire', 'Entrée de stock lors de la réception n°' . $detail['id_reception'])
                    ->countAllResults() > 0;
                if (! $hasInbound) continue;
                $stock = $this->db->table('stocks')->where(['id_produit' => $detail['id_produit'], 'id_etat' => $detail['id_etat']])->get()->getRowArray();
                if ($stock === null || (float) $stock['qte'] < (float) $line['qte_retour']) throw new \RuntimeException('Stock insuffisant pour un produit retourné.');
                $this->db->table('stocks')->where('id', $stock['id'])->set('qte', 'qte - ' . (float) $line['qte_retour'], false)->update();
                $this->db->table('mouvements_stocks')->insert(['id_stock' => $stock['id'], 'id_type_mouvement' => $sortie['id'], 'qte' => $line['qte_retour'], 'commentaire' => 'Retour fournisseur n°' . $retourId]);
            }
            $this->update($retourId, ['id_etat' => $validated]);
            if ($this->db->transStatus() === false) throw new \RuntimeException();
            $this->db->transCommit(); return true;
        } catch (\Throwable $e) { $this->db->transRollback(); $this->errors[] = $e->getMessage() ?: 'La validation du retour a échoué.'; return false; }
    }
}
