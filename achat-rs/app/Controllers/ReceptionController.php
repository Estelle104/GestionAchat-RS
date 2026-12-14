<?php

namespace App\Controllers;

use App\Models\AnomalieModel;
use App\Models\FactureModel;
use App\Models\LivraisonModel;
use App\Models\LivraisonFilleModel;
use App\Models\ReceptionModel;
use App\Models\RetourModel;
use CodeIgniter\HTTP\ResponseInterface;

class ReceptionController extends BaseController
{
    public function index(): string|ResponseInterface
    {

        $livraisonModel = new LivraisonModel();
        $livraisonFilleModel = new LivraisonFilleModel();
        $receptionModel = new ReceptionModel();
        $livraisons = [];
        foreach ($livraisonModel->getLivraisonsForReception() as $livraison) {
            $remainingLines = array_filter(
                $livraisonFilleModel->getLines((int) $livraison['id']),
                static fn (array $line): bool => (float) $line['qte_restante'] > 0,
            );
            $fiche = $receptionModel->getReceptionSheetByDelivery((int) $livraison['id']);
            if ($remainingLines !== [] || $fiche !== null) {
                $livraison['nombre_lignes_restantes'] = count($remainingLines);
                $livraison['a_reception'] = $fiche !== null;
                $livraisons[] = $livraison;
            }
        }

        return $this->render('reception/index', [
            'title' => 'Réceptions',
            'livraisons' => $livraisons,
            'success' => session()->getFlashdata('success'),
            'errors' => session()->getFlashdata('errors') ?? [],
        ]);
    }

    public function create(int $livraisonId): string|ResponseInterface
    {
     

        helper('form');
        $livraisonModel = new LivraisonModel();
        $livraisonFilleModel = new LivraisonFilleModel();
        $livraison = $livraisonModel->findForReception($livraisonId);
        if ($livraison === null) {
            return $this->response->setStatusCode(404)->setBody('Bon de livraison introuvable.');
        }

        $lignes = array_values(array_filter(
            $livraisonFilleModel->getLines($livraisonId),
            static fn (array $line): bool => (float) $line['qte_restante'] > 0,
        ));
        if ($lignes === []) {
            return redirect()->to(site_url('receptions'))
                ->with('errors', ['Ce bon de livraison a déjà été entièrement réceptionné.']);
        }

        $receptionModel = new ReceptionModel();
        $anomalieModel = new AnomalieModel();
        $idAnomalieManquante = $anomalieModel->getIdByLabel('Produit manquant');
        $anomalies = array_values(array_filter(
            $anomalieModel->getAllAnomalies(),
            static fn (array $anomalie): bool => (int) $anomalie['id'] !== $idAnomalieManquante,
        ));
        $etatsReception = [];
        foreach (['Disponible', 'Quarantaine'] as $label) {
            $id = $receptionModel->getStateId($label);
            if ($id !== null) {
                $etatsReception[] = ['id' => $id, 'libelle' => $label];
            }
        }

        return $this->render('reception/create', [
            'title' => 'Nouvelle réception',
            'livraison' => $livraison,
            'lignes' => $lignes,
            'anomalies' => $anomalies,
            'etatsReception' => $etatsReception,
            'idAnomalieManquante' => $idAnomalieManquante,
            'idEtatCloture' => $receptionModel->getStateId('Clôturé'),
            'errors' => session()->getFlashdata('errors') ?? [],
        ]);
    }

    public function store(): ResponseInterface
    {
        $rawDeliveryId = $this->request->getPost('id_livraison');
        $deliveryId = is_scalar($rawDeliveryId) ? filter_var($rawDeliveryId, FILTER_VALIDATE_INT) : false;
        if ($deliveryId === false || $deliveryId < 1) {
            return redirect()->to(site_url('receptions'))->with('errors', ['Le bon de livraison est invalide.']);
        }

        $model = new ReceptionModel();
        $receptionId = $model->createClosedReception(
            (int) $deliveryId,
            (array) $this->request->getPost('lignes'),
            (array) $this->request->getPost('details'),
        );

        if ($receptionId === false) {
            return redirect()->to(site_url('receptions/nouvelle/' . (int) $deliveryId))
                ->withInput()
                ->with('errors', $model->getErrors());
        }

        $factureModel = new FactureModel();
        $factureId = $factureModel->createFromReception(
            ['id' => $receptionId],
            $factureModel->getBillableDetails((int) $receptionId),
        );

        if ($factureId === false) {
            return redirect()->to(site_url('receptions/fiche/' . (int) $deliveryId))
                ->with('success', 'La réception n°' . $receptionId . ' a été enregistrée et clôturée. Les stocks et mouvements entrants ont été mis à jour.')
                ->with('errors', array_values($factureModel->getErrors()) ?: ['La facture n’a pas pu être générée.']);
        }

        return redirect()->to(site_url('factures/' . $factureId))
            ->with('success', 'La réception n°' . $receptionId . ' a été enregistrée et clôturée. La facture n°' . $factureId . ' a été générée.');
    }

    public function fiche(int $livraisonId): string|ResponseInterface
    {
 

        $fiche = (new ReceptionModel())->getReceptionSheetByDelivery($livraisonId);
        if ($fiche === null) {
            return $this->response->setStatusCode(404)->setBody('Aucune réception trouvée pour ce bon de livraison.');
        }

        $retourModel = new RetourModel();
        $retours = $retourModel->getForDelivery($livraisonId);
        foreach ($retours as &$retour) {
            $retour['fiche'] = $retourModel->getReturnSheet((int) $retour['id']);
        }
        unset($retour);

        return $this->render('reception/fiche', [
            'title' => 'Fiche de réception',
            'reception' => $fiche['reception'],
            'receptions' => $fiche['receptions'],
            'retours' => $retours,
        ]);
    }

    public function validateReturn(int $retourId): ResponseInterface
    {
        
        $model = new RetourModel();
        if (! $model->validateReturn($retourId)) return redirect()->back()->with('errors', $model->getErrors());
        return redirect()->back()->with('success', 'Le retour n°' . $retourId . ' a été validé et le stock a été mis à jour.');
    }

    private function isManager(): bool
    {
        return strcasecmp((string) session()->get('user_role'), 'Manager') === 0
            && strcasecmp((string) session()->get('user_type'), 'Entreprise') === 0;
    }

    private function forbidden(): ResponseInterface
    {
        return $this->response->setStatusCode(403)->setBody('La gestion des réceptions est réservée aux managers de l’entreprise.');
    }

    /** @param array<string, mixed> $data */
    private function render(string $view, array $data): string
    {
        return view($view, array_merge([
            'nomUtilisateur' => session()->get('user_name'),
            'roleUtilisateur' => session()->get('user_role'),
        ], $data));
    }
}
