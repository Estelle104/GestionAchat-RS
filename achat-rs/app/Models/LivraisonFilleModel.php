<?php

namespace App\Models;

use CodeIgniter\Model;

class LivraisonFilleModel extends Model
{
    protected $table = 'livraisons_filles';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'id_livraison',
        'id_bon_commande_fille',
        'qte',
    ];

    /** @return list<array<string, mixed>> */
    public function getLines(int $livraisonId): array
    {
        $lines = $this->db->table('livraisons_filles')
            ->select('livraisons_filles.id, livraisons_filles.qte AS qte_livree, COALESCE(SUM(receptions_filles.quantite_recu), 0) AS qte_deja_recue, produits.id AS id_produit, produits.libelle AS produit')
            ->join('bons_commandes_filles', 'bons_commandes_filles.id = livraisons_filles.id_bon_commande_fille')
            ->join('proformas_filles', 'proformas_filles.id = bons_commandes_filles.id_proforma_fille')
            ->join('demandes_filles', 'demandes_filles.id = proformas_filles.id_demande_fille')
            ->join('produits', 'produits.id = demandes_filles.id_produit')
            ->join('receptions_filles', 'receptions_filles.id_livraison_fille = livraisons_filles.id', 'left')
            ->where('livraisons_filles.id_livraison', $livraisonId)
            ->groupBy(['livraisons_filles.id', 'livraisons_filles.qte', 'produits.id', 'produits.libelle'])
            ->orderBy('livraisons_filles.id')
            ->get()
            ->getResultArray();

        foreach ($lines as &$line) {
            $line['qte_restante'] = max(0, (float) $line['qte_livree'] - (float) $line['qte_deja_recue']);
        }
        unset($line);

        return $lines;
    }
}
