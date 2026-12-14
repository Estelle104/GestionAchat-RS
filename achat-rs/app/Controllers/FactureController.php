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
        ]);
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
