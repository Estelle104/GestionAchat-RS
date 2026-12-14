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
     * @var array<string, string>
     */
    private array $errors = [];

    /**
     * @return list<array<string, mixed>>
     */
    public function getAllProducts(?string $search = null, ?int $categoryId = null): array
    {
        $builder = $this->db->table('produits p')
            ->select('p.id, p.libelle, p.id_categorie, c.libelle AS categorie')
            ->join('categories c', 'c.id = p.id_categorie');

        if ($search !== null && $search !== '') {
            $builder->like('p.libelle', $search);
        }

        if ($categoryId !== null) {
            $builder->where('p.id_categorie', $categoryId);
        }

        return $builder
            ->orderBy('p.libelle', 'ASC')
            ->orderBy('c.libelle', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getCategories(): array
    {
        return $this->db->table('categories')
            ->select('id, libelle')
            ->orderBy('libelle')
            ->get()
            ->getResultArray();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findProduct(int $id): ?array
    {
        return $this->db->table('produits p')
            ->select('p.id, p.libelle, p.id_categorie, c.libelle AS categorie')
            ->join('categories c', 'c.id = p.id_categorie')
            ->where('p.id', $id)
            ->get()
            ->getRowArray();
    }

    public function saveProduct(?int $id, mixed $rawLabel, mixed $rawCategoryId): int|false
    {
        $this->errors = [];
        $label = is_string($rawLabel) ? trim($rawLabel) : '';
        $categoryId = is_scalar($rawCategoryId)
            ? filter_var($rawCategoryId, FILTER_VALIDATE_INT)
            : false;

        if ($label === '') {
            $this->errors['libelle'] = 'Le nom du produit est obligatoire.';
        } elseif (mb_strlen($label) > 150) {
            $this->errors['libelle'] = 'Le nom du produit ne peut pas dépasser 150 caractères.';
        }

        if ($categoryId === false || $categoryId < 1) {
            $this->errors['categorie'] = 'Sélectionnez une catégorie valide.';
        } elseif ($this->db->table('categories')->where('id', $categoryId)->countAllResults() === 0) {
            $this->errors['categorie'] = 'La catégorie sélectionnée est introuvable.';
        }

        if ($this->errors !== []) {
            return false;
        }

        if ($id !== null && $this->findProduct($id) === null) {
            $this->errors['produit'] = 'Le produit est introuvable.';
            return false;
        }

        $data = [
            'libelle' => $label,
            'id_categorie' => (int) $categoryId,
        ];

        if ($id === null) {
            if (! $this->db->table($this->table)->insert($data)) {
                $this->errors['produit'] = 'Le produit n’a pas pu être créé.';
                return false;
            }

            $createdId = (int) $this->db->insertID();
            if ($createdId < 1) {
                $this->errors['produit'] = 'L’identifiant du produit créé n’a pas pu être récupéré.';
                return false;
            }

            return $createdId;
        }

        if (! $this->db->table($this->table)->where('id', $id)->update($data)) {
            $this->errors['produit'] = 'Le produit n’a pas pu être modifié.';
            return false;
        }

        return $id;
    }

    public function deleteProduct(int $id): bool
    {
        $this->errors = [];

        if ($this->findProduct($id) === null) {
            $this->errors['produit'] = 'Le produit est introuvable.';
            return false;
        }

        $isUsedInRequests = $this->db->table('demandes_filles')
            ->where('id_produit', $id)
            ->countAllResults() > 0;
        $isUsedInStock = $this->db->table('stocks')
            ->where('id_produit', $id)
            ->countAllResults() > 0;

        if ($isUsedInRequests || $isUsedInStock) {
            $this->errors['produit'] = 'Ce produit ne peut pas être supprimé, car il est déjà utilisé dans une demande ou un stock.';
            return false;
        }

        try {
            if (! $this->db->table($this->table)->where('id', $id)->delete()) {
                $this->errors['produit'] = 'Le produit n’a pas pu être supprimé.';
                return false;
            }
        } catch (\Throwable $exception) {
            log_message('error', 'Échec de suppression du produit {productId}: {message}', [
                'productId' => $id,
                'message' => $exception->getMessage(),
            ]);
            $this->errors['produit'] = 'Le produit n’a pas pu être supprimé, car il est utilisé par d’autres enregistrements.';
            return false;
        }

        return true;
    }

    /**
     * @return array<string, string>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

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
