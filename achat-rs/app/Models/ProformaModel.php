<?php

namespace App\Models;

use CodeIgniter\Model;

class ProformaModel extends Model
{
    protected $table = 'proformas';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'libelle',
        'id_fournisseur',
        'id_demande',
        'date_livraison',
        'date_echeance_paiement',
        'montant_total',
        'prix_livraison',
        'id_etat',
    ];

    public const ETAT_CREE = 'Créé';
    public const ETAT_CLOTURE = 'Clôturé';

    private const TYPE_FOURNISSEUR = 'Fournisseur';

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
     * Demandes clôturées, avec le nombre de lignes et de proformas déjà générés.
     *
     * @return list<array<string, mixed>>
     */
    public function getDemandesAProforma(): array
    {
        return $this->db->table('demandes d')
            ->select('d.id, d.libelle, d.date_creation, d.date_livraison, e.libelle AS etat,
                COUNT(DISTINCT df.id) AS nombre_lignes,
                (SELECT COUNT(*) FROM proformas p WHERE p.id_demande = d.id) AS nombre_proformas')
            ->join('etat_global e', 'e.id = d.id_etat')
            ->join('demandes_filles df', 'df.id_demande = d.id', 'left')
            ->where('e.libelle', self::ETAT_CLOTURE)
            ->groupBy('d.id, d.libelle, d.date_creation, d.date_livraison, e.libelle')
            ->orderBy('d.date_creation', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getFournisseurs(): array
    {
        return $this->db->table('utilisateurs u')
            ->select('u.id, u.nom, u.email, tu.libelle AS type')
            ->join('type_utilisateurs tu', 'tu.id = u.id_type_utilisateur')
            ->where('tu.libelle', self::TYPE_FOURNISSEUR)
            ->orderBy('u.nom')
            ->get()
            ->getResultArray();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getProformasForEntreprise(): array
    {
        return $this->db->table('proformas p')
            ->select('p.id, p.libelle, p.date_creation, p.date_livraison, p.date_echeance_paiement,
                p.montant_total, p.prix_livraison, e.libelle AS etat,
                u.nom AS fournisseur, d.id AS id_demande, d.libelle AS demande,
                (SELECT COUNT(*) FROM proformas_filles pf WHERE pf.id_proforma = p.id) AS nombre_lignes')
            ->join('etat_global e', 'e.id = p.id_etat')
            ->join('utilisateurs u', 'u.id = p.id_fournisseur')
            ->join('demandes d', 'd.id = p.id_demande')
            ->orderBy('p.date_creation', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getProformasForFournisseur(int $fournisseurId): array
    {
        return $this->db->table('proformas p')
            ->select('p.id, p.libelle, p.date_creation, p.date_livraison, p.date_echeance_paiement,
                p.montant_total, p.prix_livraison, e.libelle AS etat,
                u.nom AS fournisseur, d.id AS id_demande, d.libelle AS demande,
                (SELECT COUNT(*) FROM proformas_filles pf WHERE pf.id_proforma = p.id) AS nombre_lignes')
            ->join('etat_global e', 'e.id = p.id_etat')
            ->join('utilisateurs u', 'u.id = p.id_fournisseur')
            ->join('demandes d', 'd.id = p.id_demande')
            ->where('p.id_fournisseur', $fournisseurId)
            ->orderBy('p.date_creation', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getProformasForDemande(int $demandeId): array
    {
        return $this->db->table('proformas p')
            ->select('p.id, p.libelle, p.date_creation, p.date_livraison, p.date_echeance_paiement,
                p.montant_total, p.prix_livraison, e.libelle AS etat,
                u.nom AS fournisseur, d.id AS id_demande, d.libelle AS demande,
                (SELECT COUNT(*) FROM proformas_filles pf WHERE pf.id_proforma = p.id) AS nombre_lignes')
            ->join('etat_global e', 'e.id = p.id_etat')
            ->join('utilisateurs u', 'u.id = p.id_fournisseur')
            ->join('demandes d', 'd.id = p.id_demande')
            ->where('p.id_demande', $demandeId)
            ->orderBy('p.id')
            ->get()
            ->getResultArray();
    }

    public function countForDemande(int $demandeId): int
    {
        return $this->db->table('proformas')
            ->where('id_demande', $demandeId)
            ->countAllResults();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findDemandeForGeneration(int $demandeId): ?array
    {
        $demande = $this->db->table('demandes d')
            ->select('d.*, e.libelle AS etat, u.nom AS demandeur')
            ->join('etat_global e', 'e.id = d.id_etat')
            ->join('utilisateurs u', 'u.id = d.id_demandeur')
            ->where('d.id', $demandeId)
            ->get()
            ->getRowArray();

        return $demande ?: null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getDemandeLines(int $demandeId): array
    {
        return $this->db->table('demandes_filles df')
            ->select('df.id, df.qte, p.libelle AS produit, c.libelle AS categorie')
            ->join('produits p', 'p.id = df.id_produit')
            ->join('categories c', 'c.id = p.id_categorie')
            ->where('df.id_demande', $demandeId)
            ->orderBy('df.id')
            ->get()
            ->getResultArray();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findForUser(int $id, int $userId, bool $fournisseurOnly): ?array
    {
        $builder = $this->db->table('proformas p')
            ->select('p.id, p.libelle, p.date_creation, p.date_livraison, p.date_echeance_paiement,
                p.montant_total, p.prix_livraison, e.libelle AS etat,
                u.nom AS fournisseur, u.email AS fournisseur_email,
                d.id AS id_demande, d.libelle AS demande, d.date_livraison AS date_besoin,
                d.description AS demande_description')
            ->join('etat_global e', 'e.id = p.id_etat')
            ->join('utilisateurs u', 'u.id = p.id_fournisseur')
            ->join('demandes d', 'd.id = p.id_demande')
            ->where('p.id', $id);

        if ($fournisseurOnly) {
            $builder->where('p.id_fournisseur', $userId);
        }

        $proforma = $builder->get()->getRowArray();

        return $proforma ?: null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getLinesForProforma(int $proformaId): array
    {
        return $this->db->table('proformas_filles pf')
            ->select('pf.id, pf.id_demande_fille, pf.prix_unitaire, pf.montant_fille,
                df.qte, p.libelle AS produit, c.libelle AS categorie')
            ->join('demandes_filles df', 'df.id = pf.id_demande_fille')
            ->join('produits p', 'p.id = df.id_produit')
            ->join('categories c', 'c.id = p.id_categorie')
            ->where('pf.id_proforma', $proformaId)
            ->orderBy('pf.id')
            ->get()
            ->getResultArray();
    }

    /**
     * Génère un proforma par fournisseur sélectionné à partir d'une demande clôturée.
     *
     * @param list<mixed> $fournisseurIds
     * @return list<int>|false
     */
    public function generateProformas(int $demandeId, array $fournisseurIds): array|false
    {
        $this->errors = [];
        $nombre = (int) config('Proforma')->nombreFournisseurs;

        if ($nombre < 1) {
            $this->errors['fournisseurs'] = 'Le nombre de fournisseurs à consulter est mal configuré.';
            return false;
        }

        $ids = [];
        foreach ($fournisseurIds as $rawId) {
            if (! is_scalar($rawId) || filter_var($rawId, FILTER_VALIDATE_INT) === false || (int) $rawId < 1) {
                $this->errors['fournisseurs'] = 'La sélection des fournisseurs est invalide.';
                return false;
            }
            $ids[] = (int) $rawId;
        }
        $ids = array_values(array_unique($ids));

        if (count($ids) !== $nombre) {
            $this->errors['fournisseurs'] = sprintf(
                'Vous devez sélectionner exactement %d fournisseur(s) distinct(s).',
                $nombre,
            );
            return false;
        }

        $fournisseurs = $this->db->table('utilisateurs u')
            ->select('u.id, u.nom')
            ->join('type_utilisateurs tu', 'tu.id = u.id_type_utilisateur')
            ->whereIn('u.id', $ids)
            ->where('tu.libelle', self::TYPE_FOURNISSEUR)
            ->get()
            ->getResultArray();

        if (count($fournisseurs) !== $nombre) {
            $this->errors['fournisseurs'] = 'Un ou plusieurs utilisateurs sélectionnés ne sont pas des fournisseurs.';
            return false;
        }

        $fournisseursById = [];
        foreach ($fournisseurs as $fournisseur) {
            $fournisseursById[(int) $fournisseur['id']] = $fournisseur;
        }

        if (! $this->db->transBegin()) {
            $this->errors['generation'] = 'La transaction de génération n’a pas pu démarrer.';
            return false;
        }

        try {
            $locked = $this->db->query('SELECT id FROM demandes WHERE id = ? FOR UPDATE', [$demandeId])->getRowArray();
            if ($locked === null) {
                $this->db->transRollback();
                $this->errors['demande'] = 'La demande est introuvable.';
                return false;
            }

            $demande = $this->db->table('demandes d')
                ->select('d.id, d.libelle, e.libelle AS etat')
                ->join('etat_global e', 'e.id = d.id_etat')
                ->where('d.id', $demandeId)
                ->get()
                ->getRowArray();

            if ($demande === null || $demande['etat'] !== self::ETAT_CLOTURE) {
                $this->db->transRollback();
                $this->errors['demande'] = 'Seules les demandes clôturées peuvent générer des proformas.';
                return false;
            }

            if ($this->countForDemande($demandeId) > 0) {
                $this->db->transRollback();
                $this->errors['demande'] = 'Des proformas ont déjà été générés pour cette demande.';
                return false;
            }

            $lignes = $this->db->table('demandes_filles')
                ->select('id')
                ->where('id_demande', $demandeId)
                ->orderBy('id')
                ->get()
                ->getResultArray();

            if ($lignes === []) {
                $this->db->transRollback();
                $this->errors['demande'] = 'La demande ne contient aucun produit.';
                return false;
            }

            $etatCree = $this->getEtatId(self::ETAT_CREE);
            if ($etatCree === null) {
                $this->db->transRollback();
                $this->errors['etat'] = 'L’état « Créé » est absent de la table etat_global.';
                return false;
            }

            $created = [];
            foreach ($ids as $fournisseurId) {
                $libelle = mb_substr(
                    'Proforma demande #' . $demandeId . ' – ' . $fournisseursById[$fournisseurId]['nom'],
                    0,
                    200,
                );

                $inserted = $this->db->table('proformas')->insert([
                    'libelle' => $libelle,
                    'id_fournisseur' => $fournisseurId,
                    'id_demande' => $demandeId,
                    'date_livraison' => null,
                    'date_echeance_paiement' => null,
                    'montant_total' => 0,
                    'prix_livraison' => 0,
                    'id_etat' => $etatCree,
                ]);

                if (! $inserted) {
                    $this->db->transRollback();
                    $this->errors['generation'] = 'Un proforma n’a pas pu être enregistré.';
                    return false;
                }

                $proformaId = (int) $this->db->insertID();
                $filles = [];
                foreach ($lignes as $ligne) {
                    $filles[] = [
                        'id_proforma' => $proformaId,
                        'id_demande_fille' => (int) $ligne['id'],
                        'prix_unitaire' => 0,
                        'montant_fille' => 0,
                    ];
                }

                if ($this->db->table('proformas_filles')->insertBatch($filles) === false) {
                    $this->db->transRollback();
                    $this->errors['generation'] = 'Les lignes du proforma n’ont pas pu être enregistrées.';
                    return false;
                }

                $created[] = $proformaId;
            }

            if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                $this->db->transRollback();
                $this->errors['generation'] = 'La génération des proformas n’a pas pu être validée.';
                return false;
            }

            return $created;
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    /**
     * Un proforma est considéré comme rendu dès que sa date de livraison
     * (= date de rendu du proforma par le fournisseur) est renseignée.
     *
     * @param array<string, mixed> $proforma
     */
    public function isRendered(array $proforma): bool
    {
        return ! empty($proforma['date_livraison']);
    }

    /**
     * Enregistre la saisie du fournisseur (prix et dates) et marque le proforma
     * comme rendu via sa date de livraison.
     *
     * @param array<string, mixed> $input
     */
    public function submitProforma(int $proformaId, int $fournisseurId, array $input): bool
    {
        $this->errors = [];

        $proforma = $this->db->table('proformas p')
            ->select('p.id, p.id_fournisseur, p.date_livraison, p.date_echeance_paiement, p.prix_livraison, e.libelle AS etat')
            ->join('etat_global e', 'e.id = p.id_etat')
            ->where('p.id', $proformaId)
            ->get()
            ->getRowArray();

        if ($proforma === null) {
            $this->errors['proforma'] = 'Le proforma est introuvable.';
            return false;
        }

        if ((int) $proforma['id_fournisseur'] !== $fournisseurId) {
            $this->errors['proforma'] = 'Ce proforma ne vous appartient pas.';
            return false;
        }

        if ($this->isRendered($proforma)) {
            $this->errors['proforma'] = 'Ce proforma a déjà été rendu et ne peut plus être modifié.';
            return false;
        }

        $dateRendu = $this->parseDate($input['date_livraison'] ?? null);
        if ($dateRendu === null) {
            $this->errors['date_livraison'] = 'La date de rendu est obligatoire et doit être une date valide.';
            return false;
        }

        $dateEcheance = null;
        $rawEcheance = $input['date_echeance_paiement'] ?? null;
        if (is_string($rawEcheance) && trim($rawEcheance) !== '') {
            $dateEcheance = $this->parseDate($rawEcheance);
            if ($dateEcheance === null) {
                $this->errors['date_echeance_paiement'] = 'L’échéance de paiement doit être une date valide.';
                return false;
            }
        }

        $frais = 0.0;
        $rawFrais = $input['prix_livraison'] ?? null;
        if (is_string($rawFrais) && trim($rawFrais) !== '') {
            $parsedFrais = $this->parseMoney($rawFrais);
            if ($parsedFrais === null) {
                $this->errors['prix_livraison'] = 'Les frais de livraison doivent être un montant positif.';
                return false;
            }
            $frais = $parsedFrais;
        }

        $lignes = $this->db->table('proformas_filles pf')
            ->select('pf.id, df.qte')
            ->join('demandes_filles df', 'df.id = pf.id_demande_fille')
            ->where('pf.id_proforma', $proformaId)
            ->orderBy('pf.id')
            ->get()
            ->getResultArray();

        if ($lignes === []) {
            $this->errors['proforma'] = 'Ce proforma ne contient aucun produit.';
            return false;
        }

        $prices = $input['prix_unitaire'] ?? [];
        if (! is_array($prices)) {
            $this->errors['prix_unitaire'] = 'Les prix unitaires sont invalides.';
            return false;
        }

        $updates = [];
        $total = 0.0;
        foreach ($lignes as $ligne) {
            $lineId = (int) $ligne['id'];
            if (! array_key_exists($lineId, $prices) && ! array_key_exists((string) $lineId, $prices)) {
                $this->errors['prix_unitaire'] = 'Veuillez saisir un prix unitaire pour chaque produit.';
                return false;
            }

            $rawPrice = $prices[$lineId] ?? $prices[(string) $lineId];
            $price = $this->parseMoney($rawPrice);
            if ($price === null) {
                $this->errors['prix_unitaire'] = 'Chaque prix unitaire doit être un montant positif.';
                return false;
            }

            $montant = round($price * (float) $ligne['qte'], 2);
            $total += $montant;
            $updates[] = [
                'id' => $lineId,
                'prix_unitaire' => $price,
                'montant_fille' => $montant,
            ];
        }

        $total = round($total + $frais, 2);

        if (! $this->db->transBegin()) {
            $this->errors['enregistrement'] = 'L’enregistrement n’a pas pu démarrer.';
            return false;
        }

        try {
            $locked = $this->db->query(
                'SELECT id, date_livraison FROM proformas WHERE id = ? AND id_fournisseur = ? FOR UPDATE',
                [$proformaId, $fournisseurId],
            )->getRowArray();

            if ($locked === null || ! empty($locked['date_livraison'])) {
                $this->db->transRollback();
                $this->errors['proforma'] = 'Ce proforma a déjà été rendu et ne peut plus être modifié.';
                return false;
            }

            foreach ($updates as $update) {
                if (! $this->db->table('proformas_filles')
                    ->where('id', $update['id'])
                    ->where('id_proforma', $proformaId)
                    ->update([
                        'prix_unitaire' => $update['prix_unitaire'],
                        'montant_fille' => $update['montant_fille'],
                    ])) {
                    $this->db->transRollback();
                    $this->errors['enregistrement'] = 'Une ligne du proforma n’a pas pu être enregistrée.';
                    return false;
                }
            }

            if (! $this->db->table('proformas')
                ->where('id', $proformaId)
                ->where('id_fournisseur', $fournisseurId)
                ->update([
                    'date_livraison' => $dateRendu,
                    'date_echeance_paiement' => $dateEcheance,
                    'prix_livraison' => $frais,
                    'montant_total' => $total,
                ])) {
                $this->db->transRollback();
                $this->errors['enregistrement'] = 'Le proforma n’a pas pu être enregistré.';
                return false;
            }

            if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                $this->db->transRollback();
                $this->errors['enregistrement'] = 'Le rendu du proforma n’a pas pu être validé.';
                return false;
            }

            return true;
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    private function parseDate(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);
        if ($value === '') {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
    }

    private function parseMoney(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            $value = (string) $value;
        }

        if (! is_string($value)) {
            return null;
        }

        $value = str_replace([' ', "\u{00A0}", ','], ['', '', '.'], trim($value));
        if ($value === '' || ! is_numeric($value)) {
            return null;
        }

        $amount = (float) $value;

        return $amount < 0 ? null : round($amount, 2);
    }

    private function getEtatId(string $libelle): ?int
    {
        $etat = $this->db->table('etat_global')
            ->select('id')
            ->where('libelle', $libelle)
            ->get()
            ->getRowArray();

        return $etat === null ? null : (int) $etat['id'];
    }
}
