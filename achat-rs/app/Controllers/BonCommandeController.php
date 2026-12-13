<?php

namespace App\Controllers;

use App\Models\BonCommandeModel;
use App\Models\ProformatModelBDC;
use CodeIgniter\HTTP\ResponseInterface;

class BonCommandeController extends BaseController
{
    public function index(): string|ResponseInterface
    {
        if (! $this->isCommerce() && !$this->isFinance()) return $this->forbidden();
        return view('commandes/index', [
            'title' => 'Bons de commande',
            'nomUtilisateur' => session()->get('user_name'),
            'roleUtilisateur' => session()->get('user_role'),
            'commandes' => (new BonCommandeModel())->getAll(),
            'proformas' => (new ProformatModelBDC())->getApprovedForOrder(),
            'success' => session()->getFlashdata('success'),
            'error' => session()->getFlashdata('error'),
        ]);
    }

    public function create(): ResponseInterface
    {
        if (! $this->isCommerce() && !$this->isFinance()) return $this->forbidden();
        $id = filter_var($this->request->getPost('id_proforma'), FILTER_VALIDATE_INT);
        $name = trim((string) $this->request->getPost('libelle'));
        if ($id === false || $id < 1 || $name === '') {
            return redirect()->to(site_url('commandes'))->with('error', 'Le proforma et le libellé sont obligatoires.');
        }

        $bonId = (new BonCommandeModel())->createFromProforma((int) $id, $name);
        if ($bonId === false) {
            return redirect()->to(site_url('commandes'))->with('error', 'Ce proforma n’est pas approuvé par le DG, ne contient aucune ligne ou possède déjà un bon de commande.');
        }
        return redirect()->to(site_url('commandes/' . $bonId))->with('success', 'Le bon de commande a été créé.');
    }

    public function show(int $id): string|ResponseInterface
    {
        if (! $this->isCommerce() && !$this->isFinance()) return $this->forbidden();
        $commande = (new BonCommandeModel())->findWithLines($id);
        if ($commande === null) return $this->response->setStatusCode(404)->setBody('Bon de commande introuvable.');
        return view('commandes/show', [
            'title' => 'Bon de commande', 'nomUtilisateur' => session()->get('user_name'),
            'roleUtilisateur' => session()->get('user_role'), 'commande' => $commande,
            'success' => session()->getFlashdata('success'),
        ]);
    }

    private function isCommerce(): bool
    {
        return strtolower((string) session()->get('user_role')) === 'commerce'
            && strtolower((string) session()->get('user_type')) === 'entreprise';
    }

    private function isFinance(): bool
    {
        return strtolower((string) session()->get('user_role')) === 'finance'
            && strtolower((string) session()->get('user_type')) === 'entreprise';
    }

    private function forbidden(): ResponseInterface
    {
        return $this->response->setStatusCode(403)->setBody('L’accès aux bons de commande est réservé au service Commerce.');
    }
}
