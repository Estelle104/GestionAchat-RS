<?php

namespace App\Models;

use CodeIgniter\Model;
use Throwable;

/**
 * Pondérations de la comparaison des proformas, modifiables par la DG.
 * Les valeurs sont exprimées en pourcentages et totalisent 100.
 */
class ProformaConfigModel extends Model
{
    protected $table = 'proforma_configuration';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['poids_prix', 'poids_delai', 'poids_paiement'];
    protected $useTimestamps = false;

    /**
     * @var array<string, string>
     */
    private array $errors = [];

    /**
     * @return array<string, string>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * @return array{prix: float, delai: float, paiement: float} Pourcentages
     */
    public function getWeights(): array
    {
        try {
            $row = $this->db->table($this->table)
                ->select('poids_prix, poids_delai, poids_paiement')
                ->where('id', 1)
                ->get()
                ->getRowArray();
        } catch (Throwable) {
            $row = null;
        }

        if ($row === null) {
            $config = config('Proforma');
            $poids = [
                'prix' => (float) ($config->poidsPrix ?? 0.5),
                'delai' => (float) ($config->poidsDelai ?? 0.3),
                'paiement' => (float) ($config->poidsPaiement ?? 0.2),
            ];
            $total = array_sum($poids);

            if ($total <= 0) {
                return ['prix' => 50.0, 'delai' => 30.0, 'paiement' => 20.0];
            }

            foreach ($poids as $critere => $valeur) {
                $poids[$critere] = $valeur / $total * 100;
            }

            return $poids;
        }

        return [
            'prix' => (float) $row['poids_prix'],
            'delai' => (float) $row['poids_delai'],
            'paiement' => (float) $row['poids_paiement'],
        ];
    }

    public function saveWeights(mixed $prix, mixed $delai, mixed $paiement): bool
    {
        $this->errors = [];

        $valeurs = [
            'prix' => $this->parseWeight($prix, 'prix', 'Prix'),
            'delai' => $this->parseWeight($delai, 'delai', 'Délai de livraison'),
            'paiement' => $this->parseWeight($paiement, 'paiement', 'Échéance de paiement'),
        ];

        $total = 0.0;
        foreach ($valeurs as $valeur) {
            if ($valeur === null) {
                continue;
            }

            $total += $valeur;
        }

        if (count(array_filter($valeurs, static fn (?float $value): bool => $value === null)) === 0
            && abs($total - 100.0) > 0.001) {
            $this->errors['total'] = 'La somme des pondérations doit être égale à 100 % (saisie actuelle : '
                . number_format($total, 2, ',', ' ') . ' %).';
        }

        if ($this->errors !== []) {
            return false;
        }

        /** @var array{prix: float, delai: float, paiement: float} $valeurs */
        $data = [
            'poids_prix' => $valeurs['prix'],
            'poids_delai' => $valeurs['delai'],
            'poids_paiement' => $valeurs['paiement'],
        ];

        try {
            $exists = $this->db->table($this->table)
                ->select('id')
                ->where('id', 1)
                ->get()
                ->getRowArray() !== null;

            if (! $exists) {
                return $this->db->table($this->table)->insert(array_merge(['id' => 1], $data));
            }

            return $this->db->table($this->table)->where('id', 1)->update($data);
        } catch (Throwable) {
            $this->errors['configuration'] = 'La configuration n’a pas pu être enregistrée.';
            return false;
        }
    }

    private function parseWeight(mixed $value, string $critere, string $libelle): ?float
    {
        if (! is_string($value) && ! is_int($value) && ! is_float($value)) {
            $this->errors[$critere] = $libelle . ' : saisissez un pourcentage valide.';
            return null;
        }

        $normalized = str_replace(',', '.', trim((string) $value));
        if (! is_numeric($normalized)) {
            $this->errors[$critere] = $libelle . ' : saisissez un pourcentage valide.';
            return null;
        }

        $weight = (float) $normalized;
        if ($weight < 0 || $weight > 100) {
            $this->errors[$critere] = $libelle . ' : le pourcentage doit être compris entre 0 et 100.';
            return null;
        }

        return round($weight, 2);
    }
}
