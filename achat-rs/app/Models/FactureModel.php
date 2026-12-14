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
        if ($createdStateId === null) {
            $this->errors = ['etat' => 'L’état « Créé » doit exister dans etat_global.'];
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

            $billableDetails = $this->getBillableDetails((int) $receptionId, $detailIds);

            if (count($billableDetails) !== count($detailIds)) {
                return $this->rollbackWithError('Certains détails ne peuvent pas être facturés car ils présentent une anomalie.');
            }

            if ($billableDetails === []) {
                return $this->rollbackWithError('La réception ne contient aucun détail facturable sans anomalie.');
            }

            $productsTotal = 0.0;
            foreach ($billableDetails as $detail) {
                $productsTotal += (float) $detail['montant_fille'];
            }
            $deliveryCost = (float) ($billableDetails[0]['prix_livraison'] ?? 0);
            $invoiceTotal = round($productsTotal + $deliveryCost, 2);

            $invoice = $this->db->table('factures');
            if (! $invoice->insert([
                'id_reception' => (int) $receptionId,
                'somme_total' => $invoiceTotal,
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
     * Retourne les détails de réception facturables (sans anomalie).
     *
     * @param list<int>|null $detailIds Restreint la sélection à ces détails.
     *
     * @return list<array<string, mixed>>
     */
    public function getBillableDetails(int $receptionId, ?array $detailIds = null): array
    {
        $builder = $this->db->table('vue_facturation_lignes')
            ->select('id_reception_detail AS id, quantite AS qte, prix_unitaire, montant_ligne AS montant_fille, prix_livraison')
            ->where('id_reception', $receptionId)
            ->where('id_anomalie', null)
            ->orderBy('id_reception_detail', 'ASC');

        if ($detailIds !== null) {
            if ($detailIds === []) {
                return [];
            }
            $builder->whereIn('id_reception_detail', $detailIds);
        }

        return $builder->get()->getResultArray();
    }

    /**
     * Liste des factures avec leur réception, livraison et fournisseur.
     *
     * @return list<array<string, mixed>>
     */
    public function getAll(): array
    {
        return $this->db->table('factures f')
            ->select(
                'f.id, f.date, f.somme_total, eg.libelle AS etat, '
                . 'r.id AS id_reception, r.date_reception, l.libelle AS livraison, '
                . 'bc.libelle AS bon_commande, p.libelle AS proforma, u.nom AS fournisseur',
            )
            ->join('receptions r', 'r.id = f.id_reception')
            ->join('livraisons l', 'l.id = r.id_livraison')
            ->join('bons_commandes bc', 'bc.id = l.id_bon_commande')
            ->join('proformas p', 'p.id = bc.id_proforma')
            ->join('utilisateurs u', 'u.id = p.id_fournisseur')
            ->join('etat_global eg', 'eg.id = f.id_etat')
            ->orderBy('f.date', 'DESC')
            ->orderBy('f.id', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * Détail complet d'une facture.
     *
     * @return array<string, mixed>|null
     */
    public function findWithLines(int $invoiceId): ?array
    {
        $invoice = $this->db->table('factures f')
            ->select(
                'f.id, f.date, f.somme_total, f.id_etat, eg.libelle AS etat, '
                . 'r.id AS id_reception, r.date_reception, l.id AS id_livraison, l.libelle AS livraison, '
                . 'bc.libelle AS bon_commande, p.libelle AS proforma, d.libelle AS demande, u.nom AS fournisseur',
            )
            ->join('receptions r', 'r.id = f.id_reception')
            ->join('livraisons l', 'l.id = r.id_livraison')
            ->join('bons_commandes bc', 'bc.id = l.id_bon_commande')
            ->join('proformas p', 'p.id = bc.id_proforma')
            ->join('demandes d', 'd.id = p.id_demande')
            ->join('utilisateurs u', 'u.id = p.id_fournisseur')
            ->join('etat_global eg', 'eg.id = f.id_etat')
            ->where('f.id', $invoiceId)
            ->get()
            ->getRowArray();

        if ($invoice === null) {
            return null;
        }

        $lines = $this->db->table('factures_filles ff')
            ->select('ff.id, ff.qte, ff.montant_fille, v.produit, v.prix_unitaire')
            ->join('vue_facturation_lignes v', 'v.id_reception_detail = ff.id_reception_fille_details')
            ->where('ff.id_facture', $invoiceId)
            ->orderBy('ff.id', 'ASC')
            ->get()
            ->getResultArray();

        $productsTotal = 0.0;
        foreach ($lines as $line) {
            $productsTotal += (float) $line['montant_fille'];
        }

        $invoice['lignes'] = $lines;
        $invoice['total_produits'] = round($productsTotal, 2);
        $invoice['frais_livraison'] = round((float) $invoice['somme_total'] - $productsTotal, 2);

        return $invoice;
    }

    /**
     * @return list<array{id: int|string, libelle: string, montant: int|float|string}>
     */
    public function getCashRegisters(): array
    {
        return $this->db->table('caisses')
            ->select('id, libelle, montant')
            ->orderBy('libelle', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * @return list<array{id: int|string, libelle: string}>
     */
    public function getPaymentTypes(): array
    {
        return $this->db->table('types_paiements')
            ->select('id, libelle')
            ->orderBy('libelle', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Enregistre le paiement, la sortie de caisse et la clôture en une transaction.
     */
    public function payInvoice(int $invoiceId, mixed $rawCashId, mixed $rawPaymentTypeId): bool
    {
        $this->errors = [];
        $cashId = $this->parsePositiveId($rawCashId);
        $paymentTypeId = $this->parsePositiveId($rawPaymentTypeId);

        if ($cashId === null || $paymentTypeId === null) {
            $this->errors = ['paiement' => 'Sélectionnez une caisse et un type de paiement valides.'];
            return false;
        }

        if (! $this->db->transBegin()) {
            $this->errors = ['paiement' => 'La transaction de paiement n’a pas pu démarrer.'];
            return false;
        }

        try {
            $invoice = $this->db->query(
                'SELECT f.id, f.somme_total, eg.libelle AS etat '
                . 'FROM factures f JOIN etat_global eg ON eg.id = f.id_etat '
                . 'WHERE f.id = ? FOR UPDATE OF f',
                [$invoiceId],
            )->getRowArray();

            if ($invoice === null) {
                return $this->rollbackWithError('La facture est introuvable.');
            }

            if ($invoice['etat'] !== 'Créé') {
                return $this->rollbackWithError('Cette facture ne peut plus être payée.');
            }

            $amount = (string) $invoice['somme_total'];
            if ((float) $amount <= 0) {
                return $this->rollbackWithError('Le montant de cette facture ne permet pas un paiement.');
            }

            $cash = $this->db->query(
                'SELECT id FROM caisses WHERE id = ? FOR UPDATE',
                [$cashId],
            )->getRowArray();
            if ($cash === null) {
                return $this->rollbackWithError('La caisse sélectionnée est introuvable.');
            }

            $paymentType = $this->db->table('types_paiements')
                ->select('id')
                ->where('id', $paymentTypeId)
                ->get()
                ->getRowArray();
            if ($paymentType === null) {
                return $this->rollbackWithError('Le type de paiement sélectionné est introuvable.');
            }

            $cashUpdated = $this->db->query(
                'UPDATE caisses SET montant = montant - ? WHERE id = ? AND montant >= ?',
                [$amount, $cashId, $amount],
            );
            if (! $cashUpdated) {
                return $this->rollbackWithError('La caisse n’a pas pu être mise à jour.');
            }
            if ($this->db->affectedRows() !== 1) {
                return $this->rollbackWithError('Le montant est insuffisant dans la caisse sélectionnée.');
            }

            $movementType = $this->db->table('types_mouvements')
                ->select('id')
                ->where('LOWER(libelle) = ' . $this->db->escape('sortie'), null, false)
                ->get()
                ->getRowArray();
            if ($movementType === null) {
                return $this->rollbackWithError('Le type de mouvement « Sortie » doit être configuré.');
            }

            if (! $this->db->table('payements')->insert([
                'id_caisse' => $cashId,
                'id_facture' => $invoiceId,
                'montant' => $amount,
                'id_type_paiement' => $paymentTypeId,
            ])) {
                return $this->rollbackWithError('Le paiement n’a pas pu être enregistré.');
            }

            if (! $this->db->table('mouvements_caisses')->insert([
                'id_caisse' => $cashId,
                'id_type_mouvement' => (int) $movementType['id'],
                'montant' => $amount,
                'commentaire' => 'Paiement de la facture n°' . $invoiceId,
            ])) {
                return $this->rollbackWithError('Le mouvement de caisse n’a pas pu être enregistré.');
            }

            $closedState = $this->db->table('etat_global')
                ->select('id')
                ->where('libelle', 'Clôturé')
                ->get()
                ->getRowArray();
            if ($closedState === null) {
                return $this->rollbackWithError('L’état « Clôturé » doit être configuré.');
            }

            if (! $this->db->table('factures')
                ->where('id', $invoiceId)
                ->update(['id_etat' => (int) $closedState['id']])) {
                return $this->rollbackWithError('La facture n’a pas pu être clôturée.');
            }

            if (! $this->db->transStatus()) {
                return $this->rollbackWithError('Le paiement n’a pas pu être enregistré intégralement.');
            }

            if (! $this->db->transCommit()) {
                return $this->rollbackWithError('La transaction de paiement a échoué.');
            }

            return true;
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            log_message('error', 'Échec du paiement de la facture {invoiceId}: {message}', [
                'invoiceId' => $invoiceId,
                'message' => $exception->getMessage(),
            ]);
            $this->errors = ['paiement' => 'Une erreur est survenue pendant le paiement de la facture.'];
            return false;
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

    private function parsePositiveId(mixed $value): ?int
    {
        $id = is_scalar($value) ? filter_var($value, FILTER_VALIDATE_INT) : false;

        return $id !== false && $id > 0 ? (int) $id : null;
    }

    private function rollbackWithError(string $message): false
    {
        $this->db->transRollback();
        $this->errors = ['facture' => $message];
        return false;
    }
}
