<?php

namespace App\Controllers;

use App\Models\ProformaModel;
use CodeIgniter\HTTP\ResponseInterface;

class ProformaController extends BaseController
{
    public function index(): string|ResponseInterface
    {
        $isFournisseur = $this->isFournisseur();
        $isEntreprise = $this->isEntreprise();

        if (! $isFournisseur && ! $isEntreprise) {
            return $this->forbidden();
        }

        $model = new ProformaModel();
        $data = [
            'title' => $isFournisseur ? 'Mes proformas' : 'Proformas',
            'isFournisseur' => $isFournisseur,
            'canGenerate' => $this->canGenerate(),
            'success' => session()->getFlashdata('success'),
            'errors' => session()->getFlashdata('errors') ?? [],
        ];

        if ($isFournisseur) {
            $data['proformas'] = $model->getProformasForFournisseur((int) session()->get('user_id'));
        } else {
            $data['demandes'] = $model->getDemandesAProforma();
            $data['proformas'] = $model->getProformasForEntreprise();
        }

        return $this->render('proformas/index', $data);
    }

    public function create(int $demandeId): string|ResponseInterface
    {
        if (! $this->canGenerate()) {
            return $this->forbidden();
        }

        $model = new ProformaModel();
        $demande = $model->findDemandeForGeneration($demandeId);

        if ($demande === null) {
            return $this->response->setStatusCode(404)->setBody('Demande introuvable.');
        }

        if ($demande['etat'] !== ProformaModel::ETAT_CLOTURE) {
            return redirect()->to(site_url('proformas'))
                ->with('errors', ['demande' => 'Seules les demandes clôturées peuvent générer des proformas.']);
        }

        if ($model->countForDemande($demandeId) > 0) {
            return redirect()->to(site_url('proformas'))
                ->with('errors', ['demande' => 'Des proformas ont déjà été générés pour cette demande.']);
        }

        return $this->render('proformas/create', [
            'title' => 'Générer les proformas',
            'demande' => $demande,
            'lignes' => $model->getDemandeLines($demandeId),
            'fournisseurs' => $model->getFournisseurs(),
            'nombreFournisseurs' => (int) config('Proforma')->nombreFournisseurs,
            'errors' => session()->getFlashdata('errors') ?? [],
        ]);
    }

    public function store(int $demandeId): ResponseInterface
    {
        if (! $this->canGenerate()) {
            return $this->forbidden();
        }

        $fournisseurs = $this->request->getPost('fournisseurs');
        $model = new ProformaModel();
        $created = $model->generateProformas(
            $demandeId,
            is_array($fournisseurs) ? $fournisseurs : [],
        );

        if ($created === false) {
            return redirect()->to(site_url('proformas/generer/' . $demandeId))
                ->withInput()
                ->with('errors', $model->getErrors());
        }

        return redirect()->to(site_url('proformas'))
            ->with('success', sprintf(
                '%d proformas ont été générés et envoyés aux fournisseurs sélectionnés.',
                count($created),
            ));
    }

    public function show(int $id): string|ResponseInterface
    {
        $isFournisseur = $this->isFournisseur();

        if (! $isFournisseur && ! $this->isEntreprise()) {
            return $this->forbidden();
        }

        $model = new ProformaModel();
        $proforma = $model->findForUser($id, (int) session()->get('user_id'), $isFournisseur);

        if ($proforma === null) {
            if ($isFournisseur) {
                return $this->forbidden();
            }

            return $this->response->setStatusCode(404)->setBody('Proforma introuvable.');
        }

        return $this->render('proformas/show', [
            'title' => 'Proforma',
            'isFournisseur' => $isFournisseur,
            'proforma' => $proforma,
            'lignes' => $model->getLinesForProforma($id),
            'success' => session()->getFlashdata('success'),
            'errors' => session()->getFlashdata('errors') ?? [],
        ]);
    }

    public function fill(int $id): string|ResponseInterface
    {
        if (! $this->isFournisseur()) {
            return $this->forbidden();
        }

        $model = new ProformaModel();
        $proforma = $model->findForUser($id, (int) session()->get('user_id'), true);

        if ($proforma === null) {
            return $this->forbidden();
        }

        return $this->render('proformas/fill', [
            'title' => 'Rendre le proforma',
            'proforma' => $proforma,
            'lignes' => $model->getLinesForProforma($id),
            'errors' => session()->getFlashdata('errors') ?? [],
        ]);
    }

    public function submit(int $id): ResponseInterface
    {
        if (! $this->isFournisseur()) {
            return $this->forbidden();
        }

        $model = new ProformaModel();
        $userId = (int) session()->get('user_id');

        if ($model->findForUser($id, $userId, true) === null) {
            return $this->forbidden();
        }

        $saved = $model->submitProforma($id, $userId, [
            'prix_unitaire' => $this->request->getPost('prix_unitaire'),
            'prix_livraison' => $this->request->getPost('prix_livraison'),
            'date_livraison' => $this->request->getPost('date_livraison'),
            'date_echeance_paiement' => $this->request->getPost('date_echeance_paiement'),
        ]);

        if ($saved === false) {
            return redirect()->to(site_url('proformas/' . $id . '/remplir'))
                ->withInput()
                ->with('errors', $model->getErrors());
        }

        return redirect()->to(site_url('proformas/' . $id))
            ->with('success', 'Votre proforma a bien été rendu à l’entreprise.');
    }

    private function isEntreprise(): bool
    {
        return strcasecmp((string) session()->get('user_type'), 'Entreprise') === 0;
    }

    private function isFournisseur(): bool
    {
        return strcasecmp((string) session()->get('user_type'), 'Fournisseur') === 0;
    }

    private function canGenerate(): bool
    {
        if (! $this->isEntreprise()) {
            return false;
        }

        $role = strtolower((string) session()->get('user_role'));

        return $role === 'manager' || $role === 'dg';
    }

    /**
     * @param array<string, mixed> $data
     */
    private function render(string $view, array $data): string
    {
        return view($view, array_merge([
            'nomUtilisateur' => session()->get('user_name'),
            'roleUtilisateur' => session()->get('user_role'),
        ], $data));
    }

    private function forbidden(): ResponseInterface
    {
        return $this->response
            ->setStatusCode(403)
            ->setBody('L’accès aux proformas est réservé aux utilisateurs autorisés.');
    }
}
