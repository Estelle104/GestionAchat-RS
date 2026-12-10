<?php

namespace App\Models;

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
    private const ETAT_MODIFIE = 'Modifié';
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

    /**
     * @return list<array<string, mixed>>
     */
    public function getHistoryForDemande(int $demandeId): array
    {
        $history = $this->db->table('historique_demandes')
            ->select('historique_demandes.*, utilisateurs.nom AS utilisateur')
            ->join('utilisateurs', 'utilisateurs.id = historique_demandes.id_utilisateur')
            ->where('historique_demandes.id_demande', $demandeId)
            ->orderBy('historique_demandes.date_action', 'DESC')
            ->orderBy('historique_demandes.id', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($history as &$entry) {
            $entry['ancienne_valeur'] = $entry['ancienne_valeur'] === null
                ? null
                : json_decode((string) $entry['ancienne_valeur'], true, 512, JSON_THROW_ON_ERROR);
            $entry['nouvelle_valeur'] = $entry['nouvelle_valeur'] === null
                ? null
                : json_decode((string) $entry['nouvelle_valeur'], true, 512, JSON_THROW_ON_ERROR);
        }
        unset($entry);

        return $history;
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

            $snapshot = $this->getDemandeSnapshot($demandeId);
            if ($snapshot === null) {
                $this->db->transRollback();
                $this->errors = ['historique' => 'La demande créée n’a pas pu être préparée pour l’historisation.'];
                return false;
            }

            if (! $this->recordHistory($demandeId, $userId, self::ETAT_INITIAL, null, $snapshot)) {
                $this->db->transRollback();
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

            $oldSnapshot = $this->getDemandeSnapshot($demandeId);
            if ($oldSnapshot === null) {
                $this->db->transRollback();
                $this->errors = ['demande' => 'La demande à historiser est introuvable.'];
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

            $newSnapshot = $this->getDemandeSnapshot($demandeId);
            if ($newSnapshot === null || ! $this->recordHistory($demandeId, $userId, self::ETAT_MODIFIE, $oldSnapshot, $newSnapshot)) {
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

            $oldSnapshot = $this->getDemandeSnapshot($demandeId);
            if ($oldSnapshot === null) {
                $this->db->transRollback();
                $this->errors = ['demande' => 'La demande à historiser est introuvable.'];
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

            $newSnapshot = $this->getDemandeSnapshot($demandeId);
            if ($newSnapshot === null || ! $this->recordHistory($demandeId, $userId, self::ETAT_ANNULE, $oldSnapshot, $newSnapshot)) {
                $this->db->transRollback();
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

    /**
     * @return array<string, mixed>|null
     */
    private function getDemandeSnapshot(int $demandeId): ?array
    {
        $demande = $this->db->table('demandes')
            ->select('demandes.id, demandes.id_demandeur, demandes.libelle, demandes.description, demandes.date_creation, demandes.date_livraison, demandes.id_etat, etat_global.libelle AS etat')
            ->join('etat_global', 'etat_global.id = demandes.id_etat')
            ->where('demandes.id', $demandeId)
            ->get()
            ->getRowArray();

        if ($demande === null) {
            return null;
        }

        $demande['lignes'] = $this->getLinesForDemande($demandeId);

        return $demande;
    }

    /**
     * @param array<string, mixed>|null $oldSnapshot
     * @param array<string, mixed> $newSnapshot
     */
    private function recordHistory(
        int $demandeId,
        int $userId,
        string $action,
        ?array $oldSnapshot,
        array $newSnapshot,
    ): bool {
        $inserted = $this->db->table('historique_demandes')->insert([
            'id_demande' => $demandeId,
            'id_utilisateur' => $userId,
            'action' => $action,
            'ancienne_valeur' => $oldSnapshot === null
                ? null
                : json_encode($oldSnapshot, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'nouvelle_valeur' => json_encode($newSnapshot, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);

        if (! $inserted) {
            $this->errors = ['historique' => 'La demande n’a pas pu être historisée.'];
            return false;
        }

        return true;
    }
}
