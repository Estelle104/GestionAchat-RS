<?php

namespace App\Models;

use CodeIgniter\Model;

class ProformatModelBDC extends Model
{
    protected $table = 'proformas';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    /** @return list<array<string, mixed>> */
    public function getApprovedForOrder(): array
    {
        return $this->db->table('proformas p')
            ->select('p.id, p.libelle, p.date_creation, p.montant_total, p.prix_livraison,
                u.nom AS fournisseur, d.id AS id_demande, d.libelle AS demande')
            ->join('utilisateurs u', 'u.id = p.id_fournisseur')
            ->join('demandes d', 'd.id = p.id_demande')
            ->join('etat_global e', 'e.id = p.id_etat')
            ->whereIn('e.libelle', [ProformaModel::ETAT_CLOTURE, ProformaModel::ETAT_APPROUVE])
            ->where("EXISTS (
                SELECT 1 FROM validations_demandes v
                JOIN type_validations tv ON tv.id = v.id_type_validation
                JOIN etat_global ev ON ev.id = v.id_etat
                WHERE v.id_demande = d.id
                AND LOWER(tv.libelle) = 'dg'
                AND LOWER(ev.libelle) = 'approuvé'
            )", null, false)
            ->where('NOT EXISTS (SELECT 1 FROM bons_commandes bc WHERE bc.id_proforma = p.id)', null, false)
            ->orderBy('p.date_creation', 'DESC')
            ->get()
            ->getResultArray();
    }

    /** @return array<string, mixed>|null */
    public function findApproved(int $id): ?array
    {
        $proforma = $this->db->table('proformas p')
            ->select('p.*, u.nom AS fournisseur, d.libelle AS demande')
            ->join('utilisateurs u', 'u.id = p.id_fournisseur')
            ->join('demandes d', 'd.id = p.id_demande')
            ->join('etat_global e', 'e.id = p.id_etat')
            ->where('p.id', $id)
            ->whereIn('e.libelle', [ProformaModel::ETAT_CLOTURE, ProformaModel::ETAT_APPROUVE])
            ->where("EXISTS (
                SELECT 1 FROM validations_demandes v
                JOIN type_validations tv ON tv.id = v.id_type_validation
                JOIN etat_global ev ON ev.id = v.id_etat
                WHERE v.id_demande = p.id_demande
                AND LOWER(tv.libelle) = 'dg'
                AND LOWER(ev.libelle) = 'approuvé'
            )", null, false)
            ->where('NOT EXISTS (SELECT 1 FROM bons_commandes bc WHERE bc.id_proforma = p.id)', null, false)
            ->get()
            ->getRowArray();

        return $proforma ?: null;
    }

    /** @return list<array<string, mixed>> */
    public function getLines(int $id): array
    {
        return $this->db->table('proformas_filles pf')
            ->select('pf.id, pf.id_demande_fille, pf.prix_unitaire, pf.montant_fille,
                df.id_produit, df.qte, p.libelle AS produit')
            ->join('demandes_filles df', 'df.id = pf.id_demande_fille')
            ->join('produits p', 'p.id = df.id_produit')
            ->where('pf.id_proforma', $id)
            ->orderBy('pf.id')
            ->get()
            ->getResultArray();
    }
}
