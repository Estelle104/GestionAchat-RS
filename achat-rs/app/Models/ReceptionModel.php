<?php

namespace App\Models;

use CodeIgniter\Model;

class ReceptionModel extends Model
{
    protected $table = 'receptions';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'id_livraison',
        'date_reception',
        'id_etat',
    ];

    /** @var list<string> */
    private array $errors = [];

    /** @return list<string> */
    public function getErrors(): array
    {
        return $this->errors;
    }

    public function getStateId(string $label): ?int
    {
        $state = $this->db->table('etat_global')
            ->select('id')
            ->where('LOWER(libelle) = ' . $this->db->escape(mb_strtolower(trim($label))), null, false)
            ->get()
            ->getRowArray();

        return $state === null ? null : (int) $state['id'];
    }

    /** @return array{reception: array<string, mixed>, receptions: list<array<string,mixed>>}|null */
    public function getReceptionSheetByDelivery(int $livraisonId): ?array
    {
        $reception = $this->db->table('receptions')
            ->select('receptions.id, receptions.date_reception, etat_global.libelle AS etat, livraisons.id AS id_livraison, livraisons.libelle AS livraison, livraisons.date_livraison, bons_commandes.libelle AS bon_commande')
            ->join('livraisons', 'livraisons.id = receptions.id_livraison')
            ->join('bons_commandes', 'bons_commandes.id = livraisons.id_bon_commande')
            ->join('etat_global', 'etat_global.id = receptions.id_etat')
            ->where('receptions.id_livraison', $livraisonId)
            ->orderBy('receptions.id', 'DESC')
            ->get()
            ->getRowArray();

        if ($reception === null) {
            return null;
        }

        $lignes = $this->db->table('receptions_filles')
            ->select('receptions_filles.id, receptions_filles.quantite_recu, receptions.id AS reception_id, receptions.date_reception, receptions.id_etat AS reception_etat_id, livraisons_filles.id AS livraison_fille_id, livraisons_filles.qte AS qte_livree, produits.libelle AS produit')
            ->join('receptions', 'receptions.id = receptions_filles.id_reception')
            ->join('livraisons_filles', 'livraisons_filles.id = receptions_filles.id_livraison_fille')
            ->join('bons_commandes_filles', 'bons_commandes_filles.id = livraisons_filles.id_bon_commande_fille')
            ->join('proformas_filles', 'proformas_filles.id = bons_commandes_filles.id_proforma_fille')
            ->join('demandes_filles', 'demandes_filles.id = proformas_filles.id_demande_fille')
            ->join('produits', 'produits.id = demandes_filles.id_produit')
            ->where('receptions.id_livraison', $livraisonId)
            ->orderBy('receptions.id')
            ->orderBy('receptions_filles.id')
            ->get()
            ->getResultArray();

        $alreadyReceived = [];
        foreach ($lignes as &$ligne) {
            $deliveryLineId = (int) $ligne['livraison_fille_id'];
            $ligne['qte_avant_reception'] = max(0, (float) $ligne['qte_livree'] - ($alreadyReceived[$deliveryLineId] ?? 0));
            $alreadyReceived[$deliveryLineId] = ($alreadyReceived[$deliveryLineId] ?? 0) + (float) $ligne['quantite_recu'];
            $ligne['details'] = $this->db->table('receptions_filles_details')
                ->select('receptions_filles_details.quantite, etat_global.libelle AS etat, anomalies.libelle AS anomalie')
                ->join('etat_global', 'etat_global.id = receptions_filles_details.id_etat')
                ->join('anomalies', 'anomalies.id = receptions_filles_details.id_anomalie', 'left')
                ->where('receptions_filles_details.id_reception_fille', (int) $ligne['id'])
                ->orderBy('receptions_filles_details.id')
                ->get()
                ->getResultArray();
        }
        unset($ligne);

        $receptions = [];
        foreach ($lignes as $ligne) {
            $receptionId = (int) $ligne['reception_id'];
            if (! isset($receptions[$receptionId])) {
                $receptions[$receptionId] = [
                    'id' => $receptionId,
                    'date_reception' => $ligne['date_reception'],
                    'lignes' => [],
                ];
            }
            $receptions[$receptionId]['lignes'][] = $ligne;
        }

        return ['reception' => $reception, 'receptions' => array_values($receptions)];
    }

    /**
     * Create a closed reception, its discrepancy details, and stock entries atomically.
     *
     * @param array<string, mixed> $postedLines
     * @param array<string, mixed> $postedDetails
     */
    public function createClosedReception(int $livraisonId, array $postedLines, array $postedDetails): int|false
    {
        $this->errors = [];
        $db = $this->db;

        if (! $db->transBegin()) {
            $this->errors[] = 'La transaction de réception n’a pas pu démarrer.';
            return false;
        }

        try {
            // Serialize reception attempts for this delivery before recalculating remaining quantities.
            $delivery = $db->query('SELECT id FROM livraisons WHERE id = ? FOR UPDATE', [$livraisonId])->getRowArray();
            if ($delivery === null) {
                return $this->rollbackWithError('Le bon de livraison est introuvable.');
            }

            $deliveryLines = (new LivraisonFilleModel())->getLines($livraisonId);
            $openLines = array_values(array_filter($deliveryLines, static fn (array $line): bool => (float) $line['qte_restante'] > 0));
            if ($openLines === []) {
                return $this->rollbackWithError('Toutes les quantités de ce bon de livraison ont déjà été réceptionnées.');
            }

            $idCloture = $this->getStateId('Clôturé');
            $idDisponible = $this->getStateId('Disponible');
            $idQuarantaine = $this->getStateId('Quarantaine');
            $idRefuse = $this->getStateId('Refusé');
            $idAnomalieManquante = (new AnomalieModel())->getIdByLabel('Produit manquant');
            $idRetourCree = $this->getStateId('Créé');
            $idMouvementEntree = $db->table('types_mouvements')
                ->select('id')->where('LOWER(libelle) = ' . $db->escape('entrée'), null, false)
                ->get()->getRowArray();

            if ($idCloture === null || $idDisponible === null || $idQuarantaine === null || $idRefuse === null
                || $idAnomalieManquante === null || $idMouvementEntree === null) {
                return $this->rollbackWithError('Les états « Clôturé », « Disponible », « Quarantaine », « Refusé », l’anomalie « Produit manquant » et le mouvement « Entrée » doivent être configurés.');
            }

            $lineMap = [];
            foreach ($openLines as $line) {
                $lineMap[(int) $line['id']] = $line;
            }

            $validated = [];
            foreach ($lineMap as $lineId => $line) {
                $input = $postedLines[$lineId] ?? null;
                if (! is_array($input) || (int) ($input['id_livraison_fille'] ?? 0) !== $lineId) {
                    return $this->rollbackWithError('Les lignes envoyées ne correspondent pas au bon de livraison.');
                }

                $received = $this->parseQuantity($input['quantite_recue'] ?? null, true);
                $remaining = (float) $line['qte_restante'];
                if ($received === null || $received > $remaining + 0.0005) {
                    return $this->rollbackWithError('La quantité réellement reçue doit être comprise entre zéro et la quantité restante pour « ' . $line['produit'] . ' ».');
                }

                $details = $this->validateDetails(
                    $postedDetails[$lineId] ?? [],
                    $received,
                    $idDisponible,
                    $idQuarantaine,
                    $idAnomalieManquante,
                );
                if ($details === false) {
                    return $this->rollbackWithError('Les détails de réception de « ' . $line['produit'] . ' » sont invalides ou leur somme ne correspond pas à la quantité reçue.');
                }

                $validated[$lineId] = [
                    'line' => $line,
                    'received' => $received,
                    'missing' => max(0, $remaining - $received),
                    'details' => $details,
                ];
            }

            foreach ($postedLines as $lineId => $_input) {
                if (! isset($lineMap[(int) $lineId])) {
                    return $this->rollbackWithError('Une ligne envoyée ne fait pas partie des quantités restantes à réceptionner.');
                }
            }

            $db->table('receptions')->insert([
                'id_livraison' => $livraisonId,
                'id_etat' => $idCloture,
            ]);
            $receptionId = (int) $db->insertID();
            if ($receptionId < 1) {
                return $this->rollbackWithError('La réception n’a pas pu être enregistrée.');
            }

            $hasReturn = false;
            foreach ($validated as $item) {
                foreach ($item['details'] as $detail) {
                    if ($detail['a_retour']) { $hasReturn = true; break 2; }
                }
            }
            $returnId = null;
            if ($hasReturn) {
                if ($idRetourCree === null) return $this->rollbackWithError('L’état « Créé » doit être configuré pour enregistrer un retour.');
                $db->table('retours')->insert(['id_reception' => $receptionId, 'id_etat' => $idRetourCree, 'date_retour' => date('Y-m-d H:i:s')]);
                $returnId = (int) $db->insertID();
                if ($returnId < 1) return $this->rollbackWithError('Le retour n’a pas pu être créé.');
            }

            foreach ($validated as $item) {
                $line = $item['line'];
                $db->table('receptions_filles')->insert([
                    'id_reception' => $receptionId,
                    'id_livraison_fille' => $line['id'],
                    'quantite_recu' => $item['received'],
                ]);
                $receptionLineId = (int) $db->insertID();
                if ($receptionLineId < 1) {
                    return $this->rollbackWithError('Une ligne de réception n’a pas pu être enregistrée.');
                }

                foreach ($item['details'] as $detail) {
                    $db->table('receptions_filles_details')->insert([
                        'id_reception_fille' => $receptionLineId,
                        'quantite' => $detail['quantite'],
                        'id_etat' => $detail['id_etat'],
                        'id_anomalie' => $detail['id_anomalie'],
                    ]);
                    $detailId = (int) $db->insertID();
                    if ($detailId < 1) {
                        return $this->rollbackWithError('Un détail de réception n’a pas pu être enregistré.');
                    }

                    if ($detail['a_retour']) {
                        $db->table('retours_filles')->insert([
                            'id_retour' => $returnId,
                            'id_reception_fille_details' => $detailId,
                            'qte_retour' => $detail['quantite'],
                        ]);
                        continue;
                    }

                    $this->addStockAndMovement(
                        (int) $line['id_produit'],
                        (float) $detail['quantite'],
                        (int) $detail['id_etat'],
                        (int) $idMouvementEntree['id'],
                        $receptionId,
                    );
                }

                if ($item['missing'] > 0) {
                    $db->table('receptions_filles_details')->insert([
                        'id_reception_fille' => $receptionLineId,
                        'quantite' => $item['missing'],
                        'id_etat' => $idRefuse,
                        'id_anomalie' => $idAnomalieManquante,
                    ]);
                }
            }

            if (! $db->transStatus()) {
                return $this->rollbackWithError('La réception ou ses mouvements de stock n’ont pas pu être enregistrés.');
            }

            if (! $db->transCommit()) {
                return $this->rollbackWithError('La validation de la réception a échoué.');
            }

            return $receptionId;
        } catch (\Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Échec de création de la réception: {message}', ['message' => $exception->getMessage()]);
            $this->errors[] = 'Une erreur est survenue pendant l’enregistrement de la réception.';
            return false;
        }
    }

    /** @return list<array{quantite: float, id_etat: int, id_anomalie: int|null, a_retour: bool}>|false */
    private function validateDetails(mixed $rawDetails, float $received, int $availableId, int $quarantineId, int $missingAnomalyId): array|false
    {
        if (! is_array($rawDetails)) {
            return false;
        }

        $quantities = $rawDetails['quantite'] ?? [];
        $states = $rawDetails['id_etat'] ?? [];
        $anomalies = $rawDetails['id_anomalie'] ?? [];
        $returns = $rawDetails['retour'] ?? [];
        if (! is_array($quantities) || ! is_array($states) || ! is_array($anomalies)) {
            return false;
        }

        if ($received === 0.0) {
            foreach (array_unique(array_merge(array_values($quantities), array_values($states), array_values($anomalies), array_values($returns))) as $value) {
                if (is_scalar($value) && trim((string) $value) !== '') {
                    return false;
                }
            }
            return [];
        }

        $details = [];
        $total = 0.0;
        foreach ($quantities as $index => $rawQuantity) {
            $quantity = $this->parseQuantity($rawQuantity, false);
            $stateId = filter_var($states[$index] ?? null, FILTER_VALIDATE_INT);
            $rawAnomaly = $anomalies[$index] ?? '';
            $anomalyId = $rawAnomaly === '' ? null : filter_var($rawAnomaly, FILTER_VALIDATE_INT);

            if ($quantity === null || $stateId === false || ! in_array((int) $stateId, [$availableId, $quarantineId], true)
                || ($rawAnomaly !== '' && ($anomalyId === false || (int) $anomalyId < 1))) {
                return false;
            }

            $stateId = (int) $stateId;
            $anomalyId = $anomalyId === null ? null : (int) $anomalyId;
            if (($stateId === $availableId && $anomalyId !== null)
                || ($stateId === $quarantineId && ($anomalyId === null || $anomalyId === $missingAnomalyId))) {
                return false;
            }

            if ($anomalyId !== null && $this->db->table('anomalies')->where('id', $anomalyId)->countAllResults() !== 1) {
                return false;
            }

            $isReturn = ! empty($returns[$index]);
            if ($isReturn && $anomalyId === null) {
                return false;
            }
            $details[] = ['quantite' => $quantity, 'id_etat' => $stateId, 'id_anomalie' => $anomalyId, 'a_retour' => $isReturn];
            $total += $quantity;
        }

        if (count($details) !== count($states)
            || count($details) !== count($anomalies)
            || abs($total - $received) > 0.0005) {
            return false;
        }

        return $details;
    }

    private function parseQuantity(mixed $value, bool $allowZero): ?float
    {
        if (! is_scalar($value) || ! preg_match('/^\d{1,11}(?:\.\d{1,3})?$/D', (string) $value)) {
            return null;
        }

        $quantity = (float) $value;
        return ($allowZero ? $quantity >= 0 : $quantity > 0) ? $quantity : null;
    }

    private function addStockAndMovement(int $productId, float $quantity, int $stateId, int $movementTypeId, int $receptionId): void
    {
        $row = $this->db->query(
            'INSERT INTO stocks (id_produit, qte, id_etat) VALUES (?, ?, ?) '
            . 'ON CONFLICT (id_produit, id_etat) DO UPDATE SET qte = stocks.qte + EXCLUDED.qte RETURNING id',
            [$productId, $quantity, $stateId],
        )->getRowArray();

        if ($row === null) {
            throw new \RuntimeException('La quantité de stock n’a pas pu être mise à jour.');
        }

        $this->db->table('mouvements_stocks')->insert([
            'id_stock' => (int) $row['id'],
            'id_type_mouvement' => $movementTypeId,
            'qte' => $quantity,
            'commentaire' => 'Entrée de stock lors de la réception n°' . $receptionId,
        ]);

        if ($this->db->affectedRows() < 1) {
            throw new \RuntimeException('Le mouvement de stock n’a pas pu être enregistré.');
        }
    }

    private function rollbackWithError(string $message): false
    {
        $this->db->transRollback();
        $this->errors[] = $message;
        return false;
    }
}
