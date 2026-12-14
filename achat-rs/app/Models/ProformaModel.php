<?php

namespace App\Models;

use CodeIgniter\Database\BaseBuilder;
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
    public const ETAT_APPROUVE = 'Approuvé';
    public const ETAT_REFUSE = 'Refusé';
    public const ETAT_ANNULE = 'Annulé';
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
     * Demandes d'achat liées aux proformas : demandes clôturées et demandes
     * ayant déjà fait l'objet d'une consultation.
     *
     * @param array{q?: string, date_debut?: ?string, date_fin?: ?string} $filters
     * @return list<array<string, mixed>>
     */
    public function getDemandesAProforma(array $filters = []): array
    {
        $builder = $this->db->table('demandes d')
            ->select("d.id, d.libelle, d.date_creation, d.date_livraison, e.libelle AS etat,
                u.nom AS demandeur,
                COUNT(DISTINCT df.id) AS nombre_lignes,
                (SELECT COUNT(*) FROM proformas p
                    JOIN etat_global ep ON ep.id = p.id_etat
                    WHERE p.id_demande = d.id
                    AND ep.libelle NOT IN ('" . self::ETAT_ANNULE . "', '" . self::ETAT_REFUSE . "', '" . self::ETAT_CLOTURE . "')
                ) AS nombre_proformas,
                (SELECT COUNT(*) FROM proformas p
                    JOIN etat_global ep ON ep.id = p.id_etat
                    WHERE p.id_demande = d.id
                    AND ep.libelle = '" . self::ETAT_CREE . "'
                    AND p.date_livraison IS NOT NULL
                ) AS nombre_rendus,
                (SELECT COUNT(*) FROM proformas p
                    JOIN etat_global ep ON ep.id = p.id_etat
                    WHERE p.id_demande = d.id
                    AND ep.libelle = '" . self::ETAT_CLOTURE . "'
                ) AS a_selection,
                (SELECT COUNT(*) FROM proformas p WHERE p.id_demande = d.id) AS nombre_total")
            ->join('etat_global e', 'e.id = d.id_etat')
            ->join('utilisateurs u', 'u.id = d.id_demandeur')
            ->join('demandes_filles df', 'df.id_demande = d.id', 'left')
            ->groupStart()
                ->where('e.libelle', self::ETAT_CLOTURE)
                ->orWhereIn('d.id', static function (BaseBuilder $subquery): BaseBuilder {
                    return $subquery->select('px.id_demande')->from('proformas px');
                })
            ->groupEnd()
            ->groupBy('d.id, d.libelle, d.date_creation, d.date_livraison, e.libelle, u.nom')
            ->orderBy('d.date_creation', 'DESC');

        if (($filters['q'] ?? '') !== '') {
            $builder->groupStart()
                ->like('d.libelle', $filters['q'], 'both', null, true)
                ->orLike('u.nom', $filters['q'], 'both', null, true)
                ->groupEnd();
        }

        $this->applyDateRange($builder, 'd.date_creation', $filters);

        return $builder->get()->getResultArray();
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
    public function getProformasForFournisseur(int $fournisseurId, array $filters = []): array
    {
        $builder = $this->db->table('proformas p')
            ->select('p.id, p.libelle, p.date_creation, p.date_livraison, p.date_echeance_paiement,
                p.montant_total, p.prix_livraison, e.libelle AS etat,
                u.nom AS fournisseur, d.id AS id_demande, d.libelle AS demande,
                (SELECT COUNT(*) FROM proformas_filles pf WHERE pf.id_proforma = p.id) AS nombre_lignes')
            ->join('etat_global e', 'e.id = p.id_etat')
            ->join('utilisateurs u', 'u.id = p.id_fournisseur')
            ->join('demandes d', 'd.id = p.id_demande')
            ->where('p.id_fournisseur', $fournisseurId)
            ->orderBy('p.date_creation', 'DESC');

        if (($filters['q'] ?? '') !== '') {
            $builder->groupStart()
                ->like('p.libelle', $filters['q'], 'both', null, true)
                ->orLike('d.libelle', $filters['q'], 'both', null, true)
                ->groupEnd();
        }

        $this->applyDateRange($builder, 'p.date_livraison', $filters, false);

        return $builder->get()->getResultArray();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getProformasForDemande(int $demandeId, array $filters = []): array
    {
        $builder = $this->db->table('proformas p')
            ->select('p.id, p.libelle, p.date_creation, p.date_livraison, p.date_echeance_paiement,
                p.montant_total, p.prix_livraison, e.libelle AS etat,
                u.nom AS fournisseur, d.id AS id_demande, d.libelle AS demande,
                (SELECT COUNT(*) FROM proformas_filles pf WHERE pf.id_proforma = p.id) AS nombre_lignes')
            ->join('etat_global e', 'e.id = p.id_etat')
            ->join('utilisateurs u', 'u.id = p.id_fournisseur')
            ->join('demandes d', 'd.id = p.id_demande')
            ->where('p.id_demande', $demandeId)
            ->orderBy('p.id');

        if (($filters['q'] ?? '') !== '') {
            $builder->groupStart()
                ->like('p.libelle', $filters['q'], 'both', null, true)
                ->orLike('u.nom', $filters['q'], 'both', null, true)
                ->groupEnd();
        }

        $this->applyDateRange($builder, 'p.date_livraison', $filters, false);

        return $builder->get()->getResultArray();
    }

    /**
     * @param array{q?: string, date_debut?: ?string, date_fin?: ?string} $filters
     */
    private function applyDateRange(BaseBuilder $builder, string $column, array $filters, bool $withTime = true): void
    {
        $startSuffix = $withTime ? ' 00:00:00' : '';
        $endSuffix = $withTime ? ' 23:59:59' : '';

        if (! empty($filters['date_debut'])) {
            $builder->where($column . ' >=', $filters['date_debut'] . $startSuffix);
        }

        if (! empty($filters['date_fin'])) {
            $builder->where($column . ' <=', $filters['date_fin'] . $endSuffix);
        }
    }

    public function countForDemande(int $demandeId): int
    {
        return $this->db->table('proformas')
            ->where('id_demande', $demandeId)
            ->countAllResults();
    }

    /**
     * Proformas encore en consultation (ni annulés, ni refusés, ni clôturés).
     */
    public function countActiveForDemande(int $demandeId): int
    {
        return $this->db->table('proformas p')
            ->join('etat_global e', 'e.id = p.id_etat')
            ->where('p.id_demande', $demandeId)
            ->whereNotIn('e.libelle', [self::ETAT_ANNULE, self::ETAT_REFUSE, self::ETAT_CLOTURE])
            ->countAllResults();
    }

    public function hasSelectionForDemande(int $demandeId): bool
    {
        return $this->db->table('proformas p')
            ->join('etat_global e', 'e.id = p.id_etat')
            ->where('p.id_demande', $demandeId)
            ->where('e.libelle', self::ETAT_CLOTURE)
            ->countAllResults() > 0;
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
     * @return array<string, mixed>|null
     */
    public function findDemandeForComparison(int $demandeId): ?array
    {
        $demande = $this->db->table('demandes d')
            ->select('d.id, d.libelle, d.date_creation, d.date_livraison, d.description,
                e.libelle AS etat, u.nom AS demandeur')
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
    public function getProformasForComparison(int $demandeId): array
    {
        return $this->db->table('proformas p')
            ->select('p.id, p.libelle, p.date_creation, p.date_livraison, p.date_echeance_paiement,
                p.montant_total, p.prix_livraison, e.libelle AS etat,
                u.nom AS fournisseur, u.email AS fournisseur_email')
            ->join('etat_global e', 'e.id = p.id_etat')
            ->join('utilisateurs u', 'u.id = p.id_fournisseur')
            ->where('p.id_demande', $demandeId)
            ->orderBy('p.id')
            ->get()
            ->getResultArray();
    }

    /**
     * Compare les offres rendues d'une demande selon le prix, le délai de
     * livraison et l'échéance de paiement.
     *
     * @return array<string, mixed>|null
     */
    public function compareProformas(int $demandeId): ?array
    {
        $demande = $this->findDemandeForComparison($demandeId);

        if ($demande === null) {
            return null;
        }

        return $this->buildComparison($demande, $this->getProformasForComparison($demandeId));
    }

    /**
     * @param array<string, mixed> $demande
     * @param list<array<string, mixed>> $proformas
     * @return array<string, mixed>
     */
    private function buildComparison(array $demande, array $proformas): array
    {
        $poids = $this->normalizedWeights();
        $dateBesoin = $demande['date_livraison'] ?: null;

        $offres = [];
        $historique = [];
        $selection = null;

        foreach ($proformas as $proforma) {
            $etat = (string) $proforma['etat'];
            $row = [
                'id' => (int) $proforma['id'],
                'libelle' => $proforma['libelle'],
                'fournisseur' => $proforma['fournisseur'],
                'fournisseur_email' => $proforma['fournisseur_email'] ?? null,
                'montant_total' => $proforma['montant_total'] === null ? null : (float) $proforma['montant_total'],
                'prix_livraison' => (float) ($proforma['prix_livraison'] ?? 0),
                'date_livraison' => $proforma['date_livraison'],
                'date_echeance_paiement' => $proforma['date_echeance_paiement'],
                'etat' => $etat,
            ];
            $historique[] = $row;

            if ($etat === self::ETAT_CLOTURE) {
                $selection = $row;
                continue;
            }

            if ($etat === self::ETAT_REFUSE) {
                if ($selection === null) {
                    $selection = $row;
                }
                continue;
            }

            if ($etat !== self::ETAT_CREE) {
                continue;
            }

            if (empty($proforma['date_livraison'])) {
                $row['rendu'] = false;
                $row['motif'] = 'Proforma non rendu.';
                $offres[] = $row;
                continue;
            }

            $row['rendu'] = true;
            $offres[] = $row;
        }

        $rendus = array_values(array_filter($offres, static fn (array $o): bool => ! empty($o['rendu'])));
        $nonRendusList = array_values(array_filter($offres, static fn (array $o): bool => empty($o['rendu'])));

        if ($rendus !== []) {
            $prix = array_map(static fn (array $offre): float => (float) $offre['montant_total'], $rendus);
            $livraisons = array_map(
                static fn (array $offre): int => (int) strtotime((string) $offre['date_livraison']),
                $rendus,
            );
            $paiements = array_map(
                static fn (array $offre): ?int => empty($offre['date_echeance_paiement'])
                    ? null
                    : (int) strtotime((string) $offre['date_echeance_paiement']),
                $rendus,
            );

            $minPrix = min($prix);
            $maxPrix = max($prix);
            $minLivraison = min($livraisons);
            $maxLivraison = max($livraisons);
            $paiementsRenseignes = array_values(array_filter($paiements, static fn (?int $value): bool => $value !== null));
            $minPaiement = $paiementsRenseignes === [] ? null : min($paiementsRenseignes);
            $maxPaiement = $paiementsRenseignes === [] ? null : max($paiementsRenseignes);

            foreach ($rendus as $index => &$offre) {
                $offre['score_prix'] = $maxPrix == $minPrix
                    ? 1.0
                    : ($maxPrix - $prix[$index]) / ($maxPrix - $minPrix);
                $offre['score_delai'] = $maxLivraison === $minLivraison
                    ? 1.0
                    : ($maxLivraison - $livraisons[$index]) / ($maxLivraison - $minLivraison);

                if ($paiements[$index] === null) {
                    $offre['score_paiement'] = 0.0;
                } elseif ($maxPaiement === null || $maxPaiement === $minPaiement) {
                    $offre['score_paiement'] = 1.0;
                } else {
                    $offre['score_paiement'] = ($paiements[$index] - $minPaiement) / ($maxPaiement - $minPaiement);
                }

                $offre['score_global'] = round(100 * (
                    $poids['prix'] * $offre['score_prix']
                    + $poids['delai'] * $offre['score_delai']
                    + $poids['paiement'] * $offre['score_paiement']
                ), 2);

                $offre['meilleur_prix'] = abs($prix[$index] - $minPrix) < 0.005;
                $offre['meilleure_livraison'] = $livraisons[$index] === $minLivraison;
                $offre['meilleur_paiement'] = $paiements[$index] !== null
                    && $maxPaiement !== null
                    && $paiements[$index] === $maxPaiement;
            }
            unset($offre);

            usort($rendus, static function (array $a, array $b): int {
                $comparison = $b['score_global'] <=> $a['score_global'];
                if ($comparison !== 0) {
                    return $comparison;
                }

                $comparison = $a['montant_total'] <=> $b['montant_total'];
                if ($comparison !== 0) {
                    return $comparison;
                }

                $comparison = strcmp((string) $a['date_livraison'], (string) $b['date_livraison']);
                if ($comparison !== 0) {
                    return $comparison;
                }

                $comparison = strcmp(
                    (string) ($b['date_echeance_paiement'] ?: '0000-00-00'),
                    (string) ($a['date_echeance_paiement'] ?: '0000-00-00'),
                );
                if ($comparison !== 0) {
                    return $comparison;
                }

                return $a['id'] <=> $b['id'];
            });

            foreach ($rendus as $index => &$offre) {
                $offre['rang'] = $index + 1;
                $offre['recommande'] = $index === 0;
            }
            unset($offre);
        }

        foreach ($nonRendusList as &$offre) {
            $offre['score_prix'] = null;
            $offre['score_delai'] = null;
            $offre['score_paiement'] = null;
            $offre['score_global'] = null;
            $offre['rang'] = null;
            $offre['recommande'] = false;
            $offre['meilleur_prix'] = false;
            $offre['meilleure_livraison'] = false;
            $offre['meilleur_paiement'] = false;
        }
        unset($offre);

        $offres = array_merge($rendus, $nonRendusList);

        return [
            'demande' => $demande,
            'poids' => $poids,
            'date_besoin' => $dateBesoin,
            'offres' => $offres,
            'exclues' => [],
            'non_rendus' => $nonRendusList,
            'historique' => $historique,
            'selection' => $selection,
            'deja_decide' => $selection !== null,
            'recommande' => $rendus[0] ?? null,
            'peut_relancer' => false,
        ];
    }

    /**
     * @return array{prix: float, delai: float, paiement: float}
     */
    private function normalizedWeights(): array
    {
        $poidsConfigures = (new ProformaConfigModel())->getWeights();
        $poids = [
            'prix' => max(0.0, (float) ($poidsConfigures['prix'] ?? 0)),
            'delai' => max(0.0, (float) ($poidsConfigures['delai'] ?? 0)),
            'paiement' => max(0.0, (float) ($poidsConfigures['paiement'] ?? 0)),
        ];

        $total = array_sum($poids);
        if ($total <= 0) {
            return ['prix' => 0.5, 'delai' => 0.3, 'paiement' => 0.2];
        }

        foreach ($poids as $critere => $valeur) {
            $poids[$critere] = $valeur / $total;
        }

        return $poids;
    }

    /**
     * Enregistre la décision du DG : approbation ou refus de la meilleure offre.
     */
    public function decideProforma(int $demandeId, int $proformaId, string $decision): bool
    {
        $this->errors = [];

        if (! in_array($decision, ['approuver', 'refuser'], true)) {
            $this->errors['decision'] = 'La décision est invalide.';
            return false;
        }

        if (! $this->db->transBegin()) {
            $this->errors['decision'] = 'La transaction de décision n’a pas pu démarrer.';
            return false;
        }

        try {
            $locked = $this->db->query('SELECT id FROM demandes WHERE id = ? FOR UPDATE', [$demandeId])->getRowArray();
            if ($locked === null) {
                $this->db->transRollback();
                $this->errors['demande'] = 'La demande est introuvable.';
                return false;
            }

            $proformas = $this->db->query(
                'SELECT id FROM proformas WHERE id_demande = ? FOR UPDATE',
                [$demandeId],
            )->getResultArray();

            if ($proformas === []) {
                $this->db->transRollback();
                $this->errors['proforma'] = 'Aucun proforma n’est associé à cette demande.';
                return false;
            }

            $comparison = $this->compareProformas($demandeId);
            if ($comparison === null) {
                $this->db->transRollback();
                $this->errors['demande'] = 'La demande est introuvable.';
                return false;
            }

            if ($comparison['deja_decide']) {
                $this->db->transRollback();
                $this->errors['decision'] = 'Une décision a déjà été rendue pour cette demande.';
                return false;
            }

            if ($comparison['demande']['etat'] !== self::ETAT_CLOTURE) {
                $this->db->transRollback();
                $this->errors['demande'] = 'Seules les demandes clôturées peuvent être comparées.';
                return false;
            }

            $offres = $comparison['offres'];
            if ($offres === []) {
                $this->db->transRollback();
                $this->errors['comparaison'] = 'Aucun proforma actif ne peut être sélectionné pour cette demande.';
                return false;
            }

            $offreIds = array_map(static fn (array $offre): int => (int) $offre['id'], $offres);
            if (! in_array($proformaId, $offreIds, true)) {
                $this->db->transRollback();
                $this->errors['decision'] = 'Le proforma choisi ne fait pas partie des proformas de cette demande.';
                return false;
            }

            $etatCible = $decision === 'approuver' ? self::ETAT_CLOTURE : self::ETAT_REFUSE;
            $etatCibleId = $this->getEtatId($etatCible);
            $etatAnnuleId = $this->getEtatId(self::ETAT_ANNULE);
            $etatCreeId = $this->getEtatId(self::ETAT_CREE);

            if ($etatCibleId === null || $etatAnnuleId === null || $etatCreeId === null) {
                $this->db->transRollback();
                $this->errors['etat'] = 'Les états nécessaires à la décision sont absents de etat_global.';
                return false;
            }

            if (! $this->db->table('proformas')
                ->where('id', $proformaId)
                ->where('id_demande', $demandeId)
                ->update(['id_etat' => $etatCibleId])) {
                $this->db->transRollback();
                $this->errors['decision'] = 'Le proforma sélectionné n’a pas pu être mis à jour.';
                return false;
            }

            $this->db->query(
                'UPDATE proformas SET id_etat = ? WHERE id_demande = ? AND id <> ? AND id_etat = ?',
                [$etatAnnuleId, $demandeId, $proformaId, $etatCreeId],
            );

            if ($decision === 'refuser' && ! $this->db->table('demandes')
                ->where('id', $demandeId)
                ->update(['id_etat' => $etatAnnuleId])) {
                $this->db->transRollback();
                $this->errors['demande'] = 'La demande n’a pas pu être annulée.';
                return false;
            }

            if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                $this->db->transRollback();
                $this->errors['decision'] = 'La décision n’a pas pu être validée.';
                return false;
            }

            return true;
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    /**
     * Annule les offres en cours pour permettre une nouvelle consultation.
     */
    public function relaunchConsultation(int $demandeId): bool
    {
        $this->errors = [];

        if (! $this->db->transBegin()) {
            $this->errors['relance'] = 'La transaction de relance n’a pas pu démarrer.';
            return false;
        }

        try {
            $locked = $this->db->query('SELECT id FROM demandes WHERE id = ? FOR UPDATE', [$demandeId])->getRowArray();
            if ($locked === null) {
                $this->db->transRollback();
                $this->errors['demande'] = 'La demande est introuvable.';
                return false;
            }

            $comparison = $this->compareProformas($demandeId);
            if ($comparison === null) {
                $this->db->transRollback();
                $this->errors['demande'] = 'La demande est introuvable.';
                return false;
            }

            if ($comparison['deja_decide']) {
                $this->db->transRollback();
                $this->errors['relance'] = 'Une décision a déjà été rendue pour cette demande.';
                return false;
            }

            if ($comparison['demande']['etat'] !== self::ETAT_CLOTURE) {
                $this->db->transRollback();
                $this->errors['demande'] = 'Seules les demandes clôturées peuvent être relancées.';
                return false;
            }

            if ($comparison['offres'] !== []) {
                $this->db->transRollback();
                $this->errors['relance'] = 'Des proformas actifs existent : la relance n’est pas nécessaire.';
                return false;
            }

            $etatCreeId = $this->getEtatId(self::ETAT_CREE);
            $etatAnnuleId = $this->getEtatId(self::ETAT_ANNULE);

            if ($etatCreeId === null || $etatAnnuleId === null) {
                $this->db->transRollback();
                $this->errors['etat'] = 'Les états nécessaires à la relance sont absents de etat_global.';
                return false;
            }

            $this->db->query(
                'UPDATE proformas SET id_etat = ? WHERE id_demande = ? AND id_etat = ?',
                [$etatAnnuleId, $demandeId, $etatCreeId],
            );

            if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                $this->db->transRollback();
                $this->errors['relance'] = 'La relance n’a pas pu être validée.';
                return false;
            }

            return true;
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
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

            if ($this->countActiveForDemande($demandeId) > 0 || $this->hasSelectionForDemande($demandeId)) {
                $this->db->transRollback();
                $this->errors['demande'] = 'Des proformas sont déjà en consultation pour cette demande.';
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

        if (($proforma['etat'] ?? '') !== self::ETAT_CREE) {
            $this->errors['proforma'] = 'Cette consultation est clôturée : le proforma n’est plus modifiable.';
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
                'SELECT p.id, p.date_livraison, e.libelle AS etat
                FROM proformas p
                JOIN etat_global e ON e.id = p.id_etat
                WHERE p.id = ? AND p.id_fournisseur = ?
                FOR UPDATE OF p',
                [$proformaId, $fournisseurId],
            )->getRowArray();

            if ($locked === null || ! empty($locked['date_livraison']) || ($locked['etat'] ?? '') !== self::ETAT_CREE) {
                $this->db->transRollback();
                $this->errors['proforma'] = 'Ce proforma n’est plus disponible pour la saisie.';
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
