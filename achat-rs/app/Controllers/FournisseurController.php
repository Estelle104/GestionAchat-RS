<?php

namespace App\Controllers;

use App\Models\ProformaModel;
use CodeIgniter\HTTP\ResponseInterface;

class FournisseurController extends BaseController
{
    public function index(): string|ResponseInterface
    {
        if (! $this->canViewSuppliers()) {
            return $this->forbidden();
        }

        return view('fournisseurs/index', [
            'title' => 'Fournisseurs',
            'nomUtilisateur' => session()->get('user_name'),
            'roleUtilisateur' => session()->get('user_role'),
            'fournisseurs' => (new ProformaModel())->getFournisseurs(),
        ]);
    }

    private function canViewSuppliers(): bool
    {
        return $this->isCurrentUserManager() || $this->isCurrentUserDgResponsible();
    }

    private function forbidden(): ResponseInterface
    {
        return $this->response->setStatusCode(403)->setBody('La liste des fournisseurs est réservée aux rôles Manager et DG.');
    }
}
