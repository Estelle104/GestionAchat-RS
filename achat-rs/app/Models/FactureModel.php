<?php

namespace App\Models;

use CodeIgniter\Model;

class FactureModel extends Model
{
    protected $table = 'factures';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'id_reception',
        'date',
        'somme_total',
        'id_etat',
    ];

    /**
     * @var array<string, string>
     */
    private array $errors = [];

    /**
     * Generate an invoice for the available reception details provided.
     *
     * The caller is responsible for ensuring that the reception is eligible
     * for invoicing according to the current reception workflow.
     *
     * @param array<string, mixed> $reception Reception row containing its id.
     * @param list<array<string, mixed>> $receptionFillesDetails Detail rows containing their ids.
     */
    public function createFromReception(array $reception, array $receptionFillesDetails): int|false
    {
        $this->errors = [];

        $receptionId = filter_var($reception['id'] ?? null, FILTER_VALIDATE_INT);
        if ($receptionId === false || $receptionId < 1) {
            $this->errors = ['reception' => 'La réception est invalide.'];
            return false;
        }

        $detailIds = [];
        foreach ($receptionFillesDetails as $detail) {
            $rawId = is_array($detail) ? ($detail['id'] ?? null) : null;
            $detailId = is_scalar($rawId) ? filter_var($rawId, FILTER_VALIDATE_INT) : false;
            if ($detailId === false || $detailId < 1) {
                $this->errors = ['reception' => 'Un détail de réception fourni est invalide.'];
                return false;
            }

            $detailIds[] = (int) $detailId;
        }

        if ($detailIds === []) {
            $this->errors = ['facture' => 'La réception ne contient aucun détail à facturer.'];
            return false;
        }

        if (count($detailIds) !== count(array_unique($detailIds))) {
            $this->errors = ['facture' => 'Un détail de réception ne peut apparaître qu’une fois sur la facture.'];
            return false;
        }

        $createdStateId = $this->getStateId('Créé');
        $availableStateId = $this->getStateId('Disponible');
        if ($createdStateId === null || $availableStateId === null) {
            $this->errors = ['etat' => 'Les états « Créé » et « Disponible » doivent exister dans etat_global.'];
            return false;
        }

        if (! $this->db->transBegin()) {
            $this->errors = ['facture' => 'La transaction de création de facture n’a pas pu démarrer.'];
            return false;
        }

        try {
            $receptionRow = $this->db->query(
                'SELECT id FROM receptions WHERE id = ? FOR UPDATE',
                [(int) $receptionId],
            )->getRowArray();

            if ($receptionRow === null) {
                return $this->rollbackWithError('La réception est introuvable.');
            }

            $existingInvoice = $this->db->table('factures')
                ->where('id_reception', (int) $receptionId)
                ->get()
                ->getRowArray();

            if ($existingInvoice !== null) {
                return $this->rollbackWithError('Une facture existe déjà pour cette réception.');
            }

            $linkedDetails = $this->db->table('receptions_filles_details rfd')
                ->select('rfd.id')
                ->join('receptions_filles rf', 'rf.id = rfd.id_reception_fille')
                ->where('rf.id_reception', (int) $receptionId)
                ->whereIn('rfd.id', $detailIds)
                ->get()
                ->getResultArray();

            if (count($linkedDetails) !== count($detailIds)) {
                return $this->rollbackWithError('Tous les détails fournis ne font pas partie de cette réception.');
            }

            $billableDetails = $this->db->table('receptions_filles_details rfd')
                ->select(
                    'rfd.id, rfd.quantite AS qte, '
                    . 'ROUND(rfd.quantite * bcf.prix_unitaire, 2) AS montant_fille, '
                    . 'SUM(ROUND(rfd.quantite * bcf.prix_unitaire, 2)) OVER () AS somme_total',
                    false,
                )
                ->join('receptions_filles rf', 'rf.id = rfd.id_reception_fille')
                ->join('livraisons_filles lf', 'lf.id = rf.id_livraison_fille')
                ->join('bons_commandes_filles bcf', 'bcf.id = lf.id_bon_commande_fille')
                ->where('rf.id_reception', (int) $receptionId)
                ->whereIn('rfd.id', $detailIds)
                ->where('rfd.id_etat', $availableStateId)
                ->get()
                ->getResultArray();

            if ($billableDetails === []) {
                return $this->rollbackWithError('Aucun détail « Disponible » ne peut être facturé.');
            }

            $invoice = $this->db->table('factures');
            if (! $invoice->insert([
                'id_reception' => (int) $receptionId,
                'somme_total' => $billableDetails[0]['somme_total'],
                'id_etat' => $createdStateId,
            ])) {
                return $this->rollbackWithError('La facture n’a pas pu être créée.');
            }

            $invoiceId = (int) $this->db->insertID();
            if ($invoiceId < 1) {
                return $this->rollbackWithError('L’identifiant de la facture n’a pas pu être récupéré.');
            }

            $invoiceDetails = array_map(
                static fn (array $detail): array => [
                    'id_facture' => $invoiceId,
                    'id_reception_fille_details' => (int) $detail['id'],
                    'qte' => $detail['qte'],
                    'montant_fille' => $detail['montant_fille'],
                ],
                $billableDetails,
            );

            if (! $this->db->table('factures_filles')->insertBatch($invoiceDetails)) {
                return $this->rollbackWithError('Les lignes de facture n’ont pas pu être enregistrées.');
            }

            if (! $this->db->transStatus()) {
                return $this->rollbackWithError('La facture n’a pas pu être enregistrée intégralement.');
            }

            if (! $this->db->transCommit()) {
                return $this->rollbackWithError('La transaction de création de facture a échoué.');
            }

            return $invoiceId;
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    /**
     * @return array<string, string>
     */
    public function getErrors(): array
    {
        return $this->errors;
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

    private function rollbackWithError(string $message): false
    {
        $this->db->transRollback();
        $this->errors = ['facture' => $message];
        return false;
    }
}
