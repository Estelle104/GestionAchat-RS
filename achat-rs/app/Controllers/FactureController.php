<?php

namespace App\Controllers;

use App\Models\FactureModel;
use CodeIgniter\HTTP\ResponseInterface;

class FactureController extends BaseController
{
    public function index(): string|ResponseInterface
    {
        if (! $this->canViewInvoices()) {
            return $this->forbidden();
        }

        return view('factures/index', [
            'title' => 'Factures',
            'nomUtilisateur' => session()->get('user_name'),
            'roleUtilisateur' => session()->get('user_role'),
            'factures' => (new FactureModel())->getAll(),
            'success' => session()->getFlashdata('success'),
            'errors' => session()->getFlashdata('errors') ?? [],
        ]);
    }

    public function show(int $id): string|ResponseInterface
    {
        if (! $this->canViewInvoices()) {
            return $this->forbidden();
        }

        $facture = (new FactureModel())->findWithLines($id);
        if ($facture === null) {
            return $this->response->setStatusCode(404)->setBody('Facture introuvable.');
        }

        return view('factures/show', [
            'title' => 'Facture n°' . $facture['id'],
            'nomUtilisateur' => session()->get('user_name'),
            'roleUtilisateur' => session()->get('user_role'),
            'facture' => $facture,
            'success' => session()->getFlashdata('success'),
            'errors' => session()->getFlashdata('errors') ?? [],
        ]);
    }

    public function paymentForm(int $id): string|ResponseInterface
    {
        if (! $this->isCurrentUserFinanceResponsible()) {
            return $this->forbidden();
        }

        $model = new FactureModel();
        $facture = $model->findWithLines($id);
        if ($facture === null) {
            return $this->response->setStatusCode(404)->setBody('Facture introuvable.');
        }

        if ($facture['etat'] !== 'Créé') {
            return redirect()->to(site_url('factures/' . $id))
                ->with('errors', ['Cette facture ne peut plus être payée.']);
        }

        return view('factures/pay', [
            'title' => 'Paiement de la facture n°' . $facture['id'],
            'nomUtilisateur' => session()->get('user_name'),
            'roleUtilisateur' => session()->get('user_role'),
            'facture' => $facture,
            'caisses' => $model->getCashRegisters(),
            'typesPaiements' => $model->getPaymentTypes(),
            'errors' => session()->getFlashdata('errors') ?? [],
        ]);
    }

    public function pay(int $id): ResponseInterface
    {
        if (! $this->isCurrentUserFinanceResponsible()) {
            return $this->forbidden();
        }

        $model = new FactureModel();
        if (! $model->payInvoice(
            $id,
            $this->request->getPost('id_caisse'),
            $this->request->getPost('id_type_paiement'),
        )) {
            return redirect()->to(site_url('factures/' . $id . '/payer'))
                ->withInput()
                ->with('errors', array_values($model->getErrors()));
        }

        return redirect()->to(site_url('factures/' . $id))
            ->with('success', 'La facture a été payée et clôturée.');
    }

    private function canViewInvoices(): bool
    {
        return $this->isCurrentUserManager()
            || $this->isCurrentUserStockResponsible()
            || $this->isCurrentUserFinanceResponsible()
            || $this->isCurrentUserDgResponsible();
    }

    private function forbidden(): ResponseInterface
    {
        return $this->response->setStatusCode(403)->setBody('L’accès aux factures est réservé aux services de l’entreprise.');
    }
}
