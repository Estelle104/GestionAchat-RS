<?php

namespace App\Models;

use CodeIgniter\Model;

class BonCommandeModel extends Model
{
    protected $table = 'bons_commandes';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['libelle', 'id_proforma', 'date_creation', 'id_etat'];

    /** @return list<array<string, mixed>> */
    public function getAll(): array
    {
        return $this->db->table('bons_commandes bc')
            ->select('bc.id, bc.libelle, bc.date_creation, p.libelle AS proforma,
                u.nom AS fournisseur, e.libelle AS etat')
            ->join('proformas p', 'p.id = bc.id_proforma')
            ->join('utilisateurs u', 'u.id = p.id_fournisseur')
            ->join('etat_global e', 'e.id = bc.id_etat')
            ->orderBy('bc.date_creation', 'DESC')
            ->get()->getResultArray();
    }

    /** @return array<string, mixed>|null */
    public function findWithLines(int $id): ?array
    {
        $bon = $this->db->table('bons_commandes bc')
            ->select('bc.*, p.libelle AS proforma, p.id AS id_proforma,
                p.montant_total, p.prix_livraison, u.nom AS fournisseur,
                d.libelle AS demande, e.libelle AS etat')
            ->join('proformas p', 'p.id = bc.id_proforma')
            ->join('utilisateurs u', 'u.id = p.id_fournisseur')
            ->join('demandes d', 'd.id = p.id_demande')
            ->join('etat_global e', 'e.id = bc.id_etat')
            ->where('bc.id', $id)->get()->getRowArray();

        if ($bon === null) return null;

        $bon['lignes'] = $this->db->table('bons_commandes_filles bcf')
            ->select('bcf.qte, bcf.prix_unitaire, bcf.montant_fille, p.libelle AS produit')
            ->join('proformas_filles pf', 'pf.id = bcf.id_proforma_fille')
            ->join('demandes_filles df', 'df.id = pf.id_demande_fille')
            ->join('produits p', 'p.id = df.id_produit')
            ->where('bcf.id_bon_commande', $id)->get()->getResultArray();

        $bon['montant_total'] = 0;
        foreach ($bon['lignes'] as $ligne) {
            $bon['montant_total'] += (float) $ligne['montant_fille'];
        }

        return $bon;
    }

    public function createFromProforma(int $proformaId, string $libelle): int|false
    {
        $proformaModel = new ProformatModelBDC();
        $proforma = $proformaModel->findApproved($proformaId);
        $lines = $proformaModel->getLines($proformaId);
        $state = $this->db->table('etat_global')->select('id')->where('libelle', 'Créé')->get()->getRowArray();

        if ($proforma === null || $lines === [] || $state === null) return false;
        if ($this->db->table('bons_commandes')->where('id_proforma', $proformaId)->countAllResults() > 0) return false;

        $this->db->transStart();
        $this->db->table('bons_commandes')->insert([
            'libelle' => $libelle,
            'id_proforma' => $proformaId,
            'id_etat' => $state['id'],
        ]);
        $bonId = (int) $this->db->insertID();

        foreach ($lines as $line) {
            $this->db->table('bons_commandes_filles')->insert([
                'id_bon_commande' => $bonId,
                'id_proforma_fille' => $line['id'],
                'qte' => $line['qte'],
                'prix_unitaire' => $line['prix_unitaire'],
                'montant_fille' => $line['montant_fille'],
            ]);
        }
        $this->db->transComplete();

        return $this->db->transStatus() ? $bonId : false;
    }
}
