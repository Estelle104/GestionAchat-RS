<?php

namespace App\Models;

use CodeIgniter\Model;

class LivraisonModel extends Model
{
    protected $table = 'livraisons';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'libelle',
        'id_bon_commande',
        'date_livraison',
        'id_etat',
    ];

    /** @return list<array<string, mixed>> */
    public function getOrdersForSupplier(int $supplierId): array
    {
        return $this->db->table('bons_commandes bc')
            ->select('bc.id, bc.libelle, bc.date_creation, p.libelle AS proforma')
            ->join('proformas p', 'p.id = bc.id_proforma')
            ->where('p.id_fournisseur', $supplierId)
            ->orderBy('bc.date_creation', 'DESC')->get()->getResultArray();
    }

    /** @return list<array<string, mixed>> */
    public function getDeliveriesForSupplier(int $supplierId): array
    {
        return $this->db->table('livraisons l')
            ->select('l.id, l.libelle, l.date_livraison, bc.libelle AS bon_commande, e.libelle AS etat')
            ->join('bons_commandes bc', 'bc.id = l.id_bon_commande')
            ->join('proformas p', 'p.id = bc.id_proforma')
            ->join('etat_global e', 'e.id = l.id_etat')
            ->where('p.id_fournisseur', $supplierId)
            ->orderBy('l.date_livraison', 'DESC')->get()->getResultArray();
    }

    /** @return array<string, mixed>|null */
    public function getOrderForSupplier(int $orderId, int $supplierId): ?array
    {
        $order = $this->db->table('bons_commandes bc')
            ->select('bc.id, bc.libelle, p.id_fournisseur, p.libelle AS proforma')
            ->join('proformas p', 'p.id = bc.id_proforma')
            ->where('bc.id', $orderId)->where('p.id_fournisseur', $supplierId)
            ->get()->getRowArray();

        if ($order === null) return null;
        $order['lignes'] = $this->getRemainingLines($orderId);
        return $order;
    }

    /** @return list<array<string, mixed>> */
    private function getRemainingLines(int $orderId): array
    {
        $lines = $this->db->table('bons_commandes_filles bcf')
            ->select('bcf.id, bcf.qte AS qte_commandee, p.libelle AS produit')
            ->join('proformas_filles pf', 'pf.id = bcf.id_proforma_fille')
            ->join('demandes_filles df', 'df.id = pf.id_demande_fille')
            ->join('produits p', 'p.id = df.id_produit')
            ->where('bcf.id_bon_commande', $orderId)->orderBy('bcf.id')
            ->get()->getResultArray();

        foreach ($lines as &$line) {
            $received = $this->db->table('livraisons_filles lf')
                ->select('COALESCE(SUM(lf.qte), 0) AS total')
                ->join('livraisons l', 'l.id = lf.id_livraison')
                ->where('lf.id_bon_commande_fille', $line['id'])
                ->get()->getRowArray();
            $line['qte_deja_livree'] = (float) ($received['total'] ?? 0);
            $line['qte_restante'] = max(0, (float) $line['qte_commandee'] - $line['qte_deja_livree']);
        }
        unset($line);
        return $lines;
    }

    public function createForSupplier(int $supplierId, int $orderId, string $libelle, string $date, array $quantities): int|false
    {
        $order = $this->getOrderForSupplier($orderId, $supplierId);
        $dateObject = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($order === null || $libelle === '' || $dateObject === false || $dateObject->format('Y-m-d') !== $date) return false;

        $linesToInsert = [];
        foreach ($order['lignes'] as $line) {
            $value = $quantities[$line['id']] ?? '';
            if ($value === '' || (float) $value === 0) continue;
            if (! is_scalar($value) || ! preg_match('/^\d{1,11}(?:\.\d{1,3})?$/D', (string) $value)
                || (float) $value <= 0 || (float) $value > (float) $line['qte_restante']) return false;
            $linesToInsert[] = ['id_bon_commande_fille' => $line['id'], 'qte' => (string) $value];
        }
        if ($linesToInsert === []) return false;

        $state = $this->db->table('etat_global')->select('id')->where('libelle', 'Créé')->get()->getRowArray();
        if ($state === null) return false;
        $this->db->transStart();
        $this->db->table('livraisons')->insert([
            'libelle' => $libelle, 'id_bon_commande' => $orderId,
            'date_livraison' => $date, 'id_etat' => $state['id'],
        ]);
        $deliveryId = (int) $this->db->insertID();
        foreach ($linesToInsert as $line) {
            $line['id_livraison'] = $deliveryId;
            $this->db->table('livraisons_filles')->insert($line);
        }
        $this->db->transComplete();
        return $this->db->transStatus() ? $deliveryId : false;
    }

    /** @return array<string, mixed>|null */
    public function findForSupplier(int $deliveryId, int $supplierId): ?array
    {
        $delivery = $this->db->table('livraisons l')
            ->select('l.*, bc.libelle AS bon_commande, p.libelle AS proforma, u.nom AS fournisseur, e.libelle AS etat')
            ->join('bons_commandes bc', 'bc.id = l.id_bon_commande')
            ->join('proformas p', 'p.id = bc.id_proforma')
            ->join('utilisateurs u', 'u.id = p.id_fournisseur')
            ->join('etat_global e', 'e.id = l.id_etat')
            ->where('l.id', $deliveryId)->where('p.id_fournisseur', $supplierId)
            ->get()->getRowArray();
        if ($delivery === null) return null;
        $delivery['lignes'] = (new LivraisonFilleModel())->getLines($deliveryId);
        return $delivery;
    }

    /** @return list<array<string, mixed>> */
    public function getLivraisonsForReception(): array
    {
        return $this->db->table('livraisons')
            ->select('livraisons.id, livraisons.libelle, livraisons.date_livraison, bons_commandes.libelle AS bon_commande, etat_global.libelle AS etat')
            ->join('bons_commandes', 'bons_commandes.id = livraisons.id_bon_commande')
            ->join('etat_global', 'etat_global.id = livraisons.id_etat')
            ->orderBy('livraisons.date_livraison', 'DESC')
            ->orderBy('livraisons.id', 'DESC')
            ->get()
            ->getResultArray();
    }

    /** @return array<string, mixed>|null */
    public function findForReception(int $livraisonId): ?array
    {
        $livraison = $this->db->table('livraisons')
            ->select('livraisons.id, livraisons.libelle, livraisons.date_livraison, bons_commandes.libelle AS bon_commande, etat_global.libelle AS etat')
            ->join('bons_commandes', 'bons_commandes.id = livraisons.id_bon_commande')
            ->join('etat_global', 'etat_global.id = livraisons.id_etat')
            ->where('livraisons.id', $livraisonId)
            ->get()
            ->getRowArray();

        return $livraison ?: null;
    }

}
