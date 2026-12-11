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
