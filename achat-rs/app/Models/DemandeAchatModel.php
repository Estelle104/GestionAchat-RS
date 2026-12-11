<?php

namespace App\Models;

use CodeIgniter\Database\RawSql;
use CodeIgniter\Model;
use DateTimeImmutable;

class DemandeAchatModel extends Model
{
    protected $table = 'demandes';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'id_demandeur',
        'libelle',
        'description',
        'id_etat',
        'date_livraison',
    ];

    private const ETAT_INITIAL = 'Créé';
    private const ETAT_MODIFIE = 'Créé';
    private const ETAT_APPROUVE = 'Approuvé';
    private const ETAT_REFUSE = 'Refusé';
    private const ETAT_CLOTURE = 'Clôturé';
    private const ETAT_ANNULE = 'Annulé';

    /**
     * @var array<string, string>
     */
    private array $errors = [];

    /**
     * @var array<string, mixed>
     */
    private array $validatedMain = [];

    /**
     * @var list<array{id_produit: int, qte: string}>
     */
    private array $validatedLines = [];

    /**
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    public function validateDataDemande(array $data): array
    {
        $errors = [];
        $libelle = $data['libelle'] ?? null;
        $description = $data['description'] ?? null;
        $dateLivraison = $data['date_livraison'] ?? null;

        if (! is_string($libelle) || trim($libelle) === '') {
            $errors['libelle'] = 'Le libellé de la demande est obligatoire.';
        } elseif (mb_strlen(trim($libelle)) > 200) {
            $errors['libelle'] = 'Le libellé ne peut pas dépasser 200 caractères.';
        }

        if ($description !== null && ! is_string($description)) {
            $errors['description'] = 'La description est invalide.';
        }

        if ($dateLivraison !== null && ! is_string($dateLivraison)) {
            $errors['date_livraison'] = 'La date de livraison est invalide.';
        } elseif (is_string($dateLivraison) && trim($dateLivraison) !== '') {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', trim($dateLivraison));
            if ($date === false || $date->format('Y-m-d') !== trim($dateLivraison)) {
                $errors['date_livraison'] = 'La date de livraison est invalide.';
            }
        }

        $this->validatedMain = [
            'libelle' => is_string($libelle) ? trim($libelle) : '',
            'description' => is_string($description) && trim($description) !== '' ? trim($description) : null,
            'date_livraison' => is_string($dateLivraison) && trim($dateLivraison) !== '' ? trim($dateLivraison) : null,
        ];

        return $errors;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    public function validateDataDemandeFille(array $data): array
    {
        $errors = [];
        $products = $data['produits'] ?? null;
        $quantities = $data['quantites'] ?? null;
        $this->validatedLines = [];

        if (! is_array($products) || ! is_array($quantities) || count($products) !== count($quantities)) {
            return ['lignes' => 'Les lignes de produits sont invalides.'];
        }

        $productIds = [];
        foreach ($products as $index => $product) {
            $quantity = $quantities[$index] ?? null;

            if ((! is_scalar($product) || trim((string) $product) === '')
                && (! is_scalar($quantity) || trim((string) $quantity) === '')) {
                continue;
            }

            if (! is_scalar($product) || filter_var($product, FILTER_VALIDATE_INT) === false
                || (int) $product < 1) {
                $errors['lignes'] = 'Chaque ligne doit sélectionner un produit valide.';
                continue;
            }

            if (! is_scalar($quantity)
                || ! preg_match('/^\d{1,11}(?:\.\d{1,3})?$/D', (string) $quantity)
                || (float) $quantity <= 0) {
                $errors['lignes'] = 'Chaque quantité doit être supérieure à zéro et comporter au plus trois décimales.';
                continue;
            }

            $productId = (int) $product;
            $productIds[] = $productId;
            $this->validatedLines[] = [
                'id_produit' => $productId,
                'qte' => (string) $quantity,
            ];
        }

        if ($this->validatedLines === []) {
            $errors['lignes'] = 'Ajoutez au moins un produit à la demande.';
        }

        if ($productIds !== []) {
            $existingCount = $this->db->table('produits')
                ->whereIn('id', array_values(array_unique($productIds)))
                ->countAllResults();

            if ($existingCount !== count(array_unique($productIds))) {
                $errors['lignes'] = 'Un ou plusieurs produits sélectionnés n’existent plus.';
            }
        }

        return $errors;
    }

    /**
     * @return array<string, mixed>
     */
    public function getValidatedMain(): array
    {
        return $this->validatedMain;
    }

    /**
     * @return list<array{id_produit: int, qte: string}>
     */
    public function getValidatedLines(): array
    {
        return $this->validatedLines;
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
    public function getDemandesForUser(int $userId): array
    {
        $demandes = $this->db->table('demandes')
            ->select('demandes.*, etat_global.libelle AS etat')
            ->join('etat_global', 'etat_global.id = demandes.id_etat')
            ->where('demandes.id_demandeur', $userId)
            ->orderBy('demandes.date_creation', 'DESC')
            ->get()
            ->getResultArray();

        if ($demandes === []) {
            return [];
        }

        $ids = array_column($demandes, 'id');
        $counts = $this->db->table('demandes_filles')
            ->select('id_demande, COUNT(*) AS nombre_lignes')
            ->whereIn('id_demande', $ids)
            ->groupBy('id_demande')
            ->get()
            ->getResultArray();
        $lineCounts = [];
        foreach ($counts as $count) {
            $lineCounts[(int) $count['id_demande']] = (int) $count['nombre_lignes'];
        }

        foreach ($demandes as &$demande) {
            $demande['nombre_lignes'] = $lineCounts[(int) $demande['id']] ?? 0;
        }
        unset($demande);

        return $demandes;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getDemandesEtats(string $etats, ?string $typeValidation = null): array
    {
        $labels = array_values(array_filter(
            array_map('trim', explode(',', $etats)),
            static fn (string $label): bool => $label !== '',
        ));
        if ($labels === []) {
            return [];
        }

        $builder = $this->db->table('demandes')
            ->select('demandes.*, etat_global.libelle AS etat, utilisateurs.nom AS demandeur')
            ->join('etat_global', 'etat_global.id = demandes.id_etat')
            ->join('utilisateurs', 'utilisateurs.id = demandes.id_demandeur')
            ->whereIn('etat_global.libelle', $labels)
            ->orderBy('demandes.date_creation', 'DESC');

        if ($typeValidation !== null && trim($typeValidation) !== '') {
            $validationTypeId = $this->getValidationTypeId($typeValidation);
            if ($validationTypeId === null) {
                throw new \RuntimeException('Le type de validation « ' . trim($typeValidation) . ' » est absent de la table type_validations.');
            }

            $builder->whereNotIn('demandes.id', static function ($subquery) use ($validationTypeId) {
                return $subquery
                    ->select('id_demande')
                    ->from('validations_demandes')
                    ->where('id_type_validation', $validationTypeId);
            });
        }

        $demandes = $builder->get()->getResultArray();

        if ($demandes === []) {
            return [];
        }

        $ids = array_column($demandes, 'id');
        $counts = $this->db->table('demandes_filles')
            ->select('id_demande, COUNT(*) AS nombre_lignes')
            ->whereIn('id_demande', $ids)
            ->groupBy('id_demande')
            ->get()
            ->getResultArray();
        $lineCounts = [];
        foreach ($counts as $count) {
            $lineCounts[(int) $count['id_demande']] = (int) $count['nombre_lignes'];
        }

        foreach ($demandes as &$demande) {
            $demande['nombre_lignes'] = $lineCounts[(int) $demande['id']] ?? 0;
        }
        unset($demande);

        return $demandes;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findDemande(int $demandeId): ?array
    {
        $demande = $this->db->table('demandes')
            ->select('demandes.*, etat_global.libelle AS etat, utilisateurs.nom AS demandeur')
            ->join('etat_global', 'etat_global.id = demandes.id_etat')
            ->join('utilisateurs', 'utilisateurs.id = demandes.id_demandeur')
            ->where('demandes.id', $demandeId)
            ->get()
            ->getRowArray();

        return $demande ?: null;
    }

    public function hasValidationForType(int $demandeId, string $typeValidation): bool
    {
        $validationTypeId = $this->getValidationTypeId($typeValidation);
        if ($validationTypeId === null) {
            throw new \RuntimeException('Le type de validation « ' . trim($typeValidation) . ' » est absent de la table type_validations.');
        }

        return $this->db->table('validations_demandes')
            ->where('id_demande', $demandeId)
            ->where('id_type_validation', $validationTypeId)
            ->countAllResults() > 0;
    }

    public function enregistrerValidation(
        int $demandeId,
        int $userId,
        string $typeValidation,
        string $etatValidation,
        ?string $commentaire = null,
    ): bool {
        if (! in_array($etatValidation, [self::ETAT_APPROUVE, self::ETAT_REFUSE], true)) {
            $this->errors = ['validation' => 'La décision de validation est invalide.'];
            return false;
        }

        $createdStateId = $this->getStateId(self::ETAT_INITIAL);
        $validationStateId = $this->getStateId($etatValidation);
        $validationTypeId = $this->getValidationTypeId($typeValidation);
        $closedStateId = $etatValidation === self::ETAT_APPROUVE
            ? $this->getStateId(self::ETAT_CLOTURE)
            : null;

        if (
            $createdStateId === null
            || $validationStateId === null
            || ($etatValidation === self::ETAT_APPROUVE && $closedStateId === null)
        ) {
            $requiredStates = $etatValidation === self::ETAT_APPROUVE
                ? '« Créé », « Approuvé » et « Clôturé »'
                : '« Créé » et « Refusé »';
            $this->errors = ['etat' => 'Les états ' . $requiredStates . ' doivent exister dans etat_global.'];
            return false;
        }

        if ($validationTypeId === null) {
            $this->errors = ['validation' => 'Le type de validation « ' . trim($typeValidation) . ' » est absent de la table type_validations.'];
            return false;
        }

        if (! $this->db->transBegin()) {
            $this->errors = ['enregistrement' => 'La transaction de validation n’a pas pu démarrer.'];
            return false;
        }

        try {
            $demande = $this->db->query(
                'SELECT id FROM demandes WHERE id = ? AND id_etat = ? FOR UPDATE',
                [$demandeId, $createdStateId],
            )
                ->getRowArray();

            if ($demande === null) {
                $this->db->transRollback();
                $this->errors = ['demande' => 'Cette demande n’est plus à l’état « Créé » ou est introuvable.'];
                return false;
            }

            $validationExistante = $this->db->table('validations_demandes')
                ->where('id_demande', $demandeId)
                ->where('id_type_validation', $validationTypeId)
                ->get()
                ->getRowArray();

            if ($validationExistante !== null) {
                $this->db->transRollback();
                $this->errors = ['validation' => 'Ce type de validation a déjà été enregistré pour cette demande.'];
                return false;
            }

            $validationBuilder = $this->db->table('validations_demandes');
            $inserted = $validationBuilder
                ->set('date_validation', 'CURRENT_TIMESTAMP', false)
                ->insert([
                    'id_demande' => $demandeId,
                    'id_utilisateur' => $userId,
                    'id_type_validation' => $validationTypeId,
                    'id_etat' => $validationStateId,
                    'commentaire' => $commentaire,
                ]);

            if (! $inserted) {
                $this->db->transRollback();
                $this->errors = ['validation' => 'La validation n’a pas pu être enregistrée.'];
                return false;
            }

            if ($etatValidation === self::ETAT_REFUSE) {
                $demandeBuilder = $this->db->table('demandes');
                $updated = $demandeBuilder
                    ->set('date_envoye', 'CURRENT_TIMESTAMP', false)
                    ->where('id', $demandeId)
                    ->where('id_etat', $createdStateId)
                    ->update(['id_etat' => $validationStateId]);

                if (! $updated || $this->db->affectedRows() === 0) {
                    $this->db->transRollback();
                    $this->errors = ['demande' => 'La demande n’a pas pu être refusée.'];
                    return false;
                }
            } else {
                $totalTypesValidation = $this->db->table('type_validations')
                    ->countAllResults();
                if ($totalTypesValidation === 0) {
                    $this->db->transRollback();
                    $this->errors = ['validation' => 'Aucun type de validation n’est configuré.'];
                    return false;
                }

                $validationsApprouvees = $this->db->table('validations_demandes')
                    ->where('id_demande', $demandeId)
                    ->where('id_etat', $validationStateId)
                    ->countAllResults();

                if ($validationsApprouvees === $totalTypesValidation) {
                    $demandeBuilder = $this->db->table('demandes');
                    $updated = $demandeBuilder
                        ->where('id', $demandeId)
                        ->where('id_etat', $createdStateId)
                        ->update(['id_etat' => $closedStateId]);

                    if (! $updated || $this->db->affectedRows() === 0) {
                        $this->db->transRollback();
                        $this->errors = ['demande' => 'La demande n’a pas pu être clôturée après validation.'];
                        return false;
                    }
                }
            }

            if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                $this->db->transRollback();
                $this->errors = ['enregistrement' => 'La transaction de validation n’a pas pu être validée.'];
                return false;
            }

            return true;
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findOwnedDemande(int $demandeId, int $userId): ?array
    {
        $demande = $this->db->table('demandes')
            ->select('demandes.*, etat_global.libelle AS etat')
            ->join('etat_global', 'etat_global.id = demandes.id_etat')
            ->where('demandes.id', $demandeId)
            ->where('demandes.id_demandeur', $userId)
            ->get()
            ->getRowArray();

        return $demande ?: null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getLinesForDemande(int $demandeId): array
    {
        return $this->db->table('demandes_filles')
            ->select('demandes_filles.id, demandes_filles.id_produit, demandes_filles.qte, produits.libelle AS produit, categories.libelle AS categorie')
            ->join('produits', 'produits.id = demandes_filles.id_produit')
            ->join('categories', 'categories.id = produits.id_categorie')
            ->where('demandes_filles.id_demande', $demandeId)
            ->orderBy('demandes_filles.id')
            ->get()
            ->getResultArray();
    }

    public function isEditableStatus(string $status): bool
    {
        return in_array($status, [self::ETAT_INITIAL, self::ETAT_MODIFIE], true);
    }

    public function insertDemandes(array $data, int $userId): int|false
    {
        $errors = $this->validateDataDemande($data);
        if ($errors !== []) {
            $this->errors = $errors;
            return false;
        }

        $initialStateId = $this->getInitialStateId();
        if ($initialStateId === null) {
            $this->errors = ['etat' => 'L’état initial « Créé » est absent de la table etat_global.'];
            return false;
        }

        $inserted = $this->db->table('demandes')->insert([
            'id_demandeur' => $userId,
            'libelle' => $this->validatedMain['libelle'],
            'description' => $this->validatedMain['description'],
            'date_livraison' => $this->validatedMain['date_livraison'],
            'id_etat' => $initialStateId,
        ]);

        if (! $inserted) {
            $this->errors = ['enregistrement' => 'La demande principale n’a pas pu être enregistrée.'];
            return false;
        }

        return (int) $this->db->insertID();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function insertDemandeFille(array $data, int $demandeId): bool
    {
        $errors = $this->validateDataDemandeFille($data);
        if ($errors !== []) {
            $this->errors = $errors;
            return false;
        }

        $lines = array_map(
            static fn (array $line): array => $line + ['id_demande' => $demandeId],
            $this->validatedLines,
        );

        if ($this->db->table('demandes_filles')->insertBatch($lines) === false) {
            $this->errors = ['enregistrement' => 'Les produits de la demande n’ont pas pu être enregistrés.'];
            return false;
        }

        return true;
    }

    /**
     * @param array<string, mixed> $dataMere
     * @param array<string, mixed> $dataFilles
     */
    public function createDemande(array $dataMere, array $dataFilles, int $userId): int|false
    {
        $errors = array_merge(
            $this->validateDataDemande($dataMere),
            $this->validateDataDemandeFille($dataFilles),
        );
        if ($errors !== []) {
            $this->errors = $errors;
            return false;
        }

        if (! $this->db->transBegin()) {
            $this->errors = ['enregistrement' => 'La transaction de création n’a pas pu démarrer.'];
            return false;
        }

        try {
            $demandeId = $this->insertDemandes($dataMere, $userId);
            if ($demandeId === false || ! $this->insertDemandeFille($dataFilles, $demandeId)) {
                $this->db->transRollback();
                return false;
            }

            if (! $this->db->transStatus()) {
                $this->db->transRollback();
                $this->errors = ['enregistrement' => 'La demande n’a pas pu être enregistrée.'];
                return false;
            }

            if (! $this->db->transCommit()) {
                $this->db->transRollback();
                $this->errors = ['enregistrement' => 'La transaction de création n’a pas pu être validée.'];
                return false;
            }

            return $demandeId;
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    /**
     * @param array<string, mixed> $dataMere
     * @param array<string, mixed> $dataFilles
     */
    public function updateDemande(int $demandeId, int $userId, array $dataMere, array $dataFilles): bool
    {
        $errors = array_merge(
            $this->validateDataDemande($dataMere),
            $this->validateDataDemandeFille($dataFilles),
        );
        if ($errors !== []) {
            $this->errors = $errors;
            return false;
        }

        $editableStateIds = $this->getEditableStateIds();
        $modifiedStateId = $this->getStateId(self::ETAT_MODIFIE);
        if ($editableStateIds === [] || $modifiedStateId === null) {
            $this->errors = ['etat' => 'Les états « Créé » et « Modifié » doivent exister dans etat_global.'];
            return false;
        }

        if (! $this->db->transBegin()) {
            $this->errors = ['enregistrement' => 'La transaction de modification n’a pas pu démarrer.'];
            return false;
        }

        try {
            $demande = $this->db->table('demandes')
                ->where('id', $demandeId)
                ->where('id_demandeur', $userId)
                ->whereIn('id_etat', $editableStateIds)
                ->get()
                ->getRowArray();

            if ($demande === null) {
                $this->db->transRollback();
                $this->errors = ['demande' => 'Cette demande n’est plus modifiable.'];
                return false;
            }

            $updated = $this->db->table('demandes')
                ->where('id', $demandeId)
                ->where('id_demandeur', $userId)
                ->whereIn('id_etat', $editableStateIds)
                ->update([
                    'libelle' => $this->validatedMain['libelle'],
                    'description' => $this->validatedMain['description'],
                    'date_livraison' => $this->validatedMain['date_livraison'],
                    'id_etat' => $modifiedStateId,
                ]);

            if (! $updated) {
                $this->db->transRollback();
                $this->errors = ['enregistrement' => 'La demande n’a pas pu être modifiée.'];
                return false;
            }

            $deletedLines = $this->db->table('demandes_filles')
                ->where('id_demande', $demandeId)
                ->delete();

            if (! $deletedLines) {
                $this->db->transRollback();
                $this->errors = ['enregistrement' => 'Les anciennes lignes de la demande n’ont pas pu être remplacées.'];
                return false;
            }

            if (! $this->insertDemandeFille($dataFilles, $demandeId) || ! $this->db->transStatus()) {
                $this->db->transRollback();
                return false;
            }

            if (! $this->db->transCommit()) {
                $this->db->transRollback();
                $this->errors = ['enregistrement' => 'La transaction de modification n’a pas pu être validée.'];
                return false;
            }

            return true;
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function cancelOwnedDemande(int $demandeId, int $userId): bool
    {
        $editableStateIds = $this->getEditableStateIds();
        $cancelledStateId = $this->getStateId(self::ETAT_ANNULE);
        if ($editableStateIds === [] || $cancelledStateId === null) {
            $this->errors = ['etat' => 'Les états « Créé », « Modifié » et « Annulé » doivent exister dans etat_global.'];
            return false;
        }

        if (! $this->db->transBegin()) {
            $this->errors = ['enregistrement' => 'La transaction d’annulation n’a pas pu démarrer.'];
            return false;
        }

        try {
            $demande = $this->db->table('demandes')
                ->where('id', $demandeId)
                ->where('id_demandeur', $userId)
                ->whereIn('id_etat', $editableStateIds)
                ->get()
                ->getRowArray();

            if ($demande === null) {
                $this->db->transRollback();
                $this->errors = ['demande' => 'Cette demande ne peut plus être annulée.'];
                return false;
            }

            $updated = $this->db->table('demandes')
                ->where('id', $demandeId)
                ->where('id_demandeur', $userId)
                ->whereIn('id_etat', $editableStateIds)
                ->update(['id_etat' => $cancelledStateId]);

            if (! $updated || $this->db->affectedRows() === 0) {
                $this->db->transRollback();
                $this->errors = ['demande' => 'La demande n’a pas pu être annulée.'];
                return false;
            }

            if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                $this->db->transRollback();
                $this->errors = ['enregistrement' => 'La transaction d’annulation n’a pas pu être validée.'];
                return false;
            }

            return true;
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    private function getInitialStateId(): ?int
    {
        return $this->getStateId(self::ETAT_INITIAL);
    }

    private function getStateId(string $label): ?int
    {
        $state = $this->db->table('etat_global')
            ->select('id')
            ->where('libelle', $label)
            ->get()
            ->getRowArray();

        return $state === null ? null : (int) $state['id'];
    }

    private function getValidationTypeId(string $label): ?int
    {
        $normalizedLabel = strtolower(trim($label));
        if ($normalizedLabel === '') {
            return null;
        }

        $type = $this->db->table('type_validations')
            ->select('id')
            ->where(new RawSql('LOWER(libelle) = ' . $this->db->escape($normalizedLabel)))
            ->get()
            ->getRowArray();

        return $type === null ? null : (int) $type['id'];
    }

    /**
     * @return list<int>
     */
    private function getEditableStateIds(): array
    {
        $states = $this->db->table('etat_global')
            ->select('id')
            ->whereIn('libelle', [self::ETAT_INITIAL, self::ETAT_MODIFIE])
            ->get()
            ->getResultArray();

        $ids = array_map(static fn (array $state): int => (int) $state['id'], $states);

        if ($this->getStateId(self::ETAT_INITIAL) === null || $this->getStateId(self::ETAT_MODIFIE) === null) {
            return [];
        }

        return $ids;
    }

}
