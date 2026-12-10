<?php

namespace App\Models;

use CodeIgniter\Model;

class ProduitModel extends Model
{
    protected $table = 'produits';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'libelle',
        'id_categorie',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function getAvailableProducts(): array
    {
        return $this->db->table($this->table)
            ->select('produits.id, produits.libelle, categories.libelle AS categorie')
            ->join('categories', 'categories.id = produits.id_categorie')
            ->orderBy('categories.libelle')
            ->orderBy('produits.libelle')
            ->get()
            ->getResultArray();
    }

    /**
     * @param list<int> $ids
     * @return list<array<string, mixed>>
     */
    public function findByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return $this->db->table($this->table)
            ->select('produits.id, produits.libelle, categories.libelle AS categorie')
            ->join('categories', 'categories.id = produits.id_categorie')
            ->whereIn('produits.id', array_values(array_unique($ids)))
            ->orderBy('categories.libelle')
            ->orderBy('produits.libelle')
            ->get()
            ->getResultArray();
    }
}
