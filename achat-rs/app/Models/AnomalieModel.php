<?php

namespace App\Models;

use CodeIgniter\Model;

class AnomalieModel extends Model
{
    protected $table = 'anomalies';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'libelle',
        'description',
    ];

    /** @return list<array<string, mixed>> */
    public function getAllAnomalies(): array
    {
        return $this->orderBy('libelle')->findAll();
    }

    public function getIdByLabel(string $label): ?int
    {
        foreach ($this->getAllAnomalies() as $anomalie) {
            if (strcasecmp(trim((string) $anomalie['libelle']), trim($label)) === 0) {
                return (int) $anomalie['id'];
            }
        }

        return null;
    }
}
