<?php

namespace App\Controllers;

use App\Models\ProformaConfigModel;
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
        $filters = $this->getFilters();

        $data = [
            'title' => $isFournisseur ? 'Mes proformas' : 'Demandes d’achat',
            'isFournisseur' => $isFournisseur,
            'canGenerate' => $this->canGenerate(),
            'canDecide' => $this->isDg(),
            'etatCree' => ProformaModel::ETAT_CREE,
            'filters' => $filters,
            'success' => session()->getFlashdata('success'),
            'errors' => session()->getFlashdata('errors') ?? [],
        ];

        if ($isFournisseur) {
            $data['proformas'] = $model->getProformasForFournisseur(
                (int) session()->get('user_id'),
                $filters,
            );
        } else {
            $data['demandes'] = $model->getDemandesAProforma($filters);
        }

        return $this->render('proformas/index', $data);
    }

    public function demande(int $demandeId): string|ResponseInterface
    {
        if (! $this->isEntreprise()) {
            return $this->forbidden();
        }

        $model = new ProformaModel();
        $demande = $model->findDemandeForGeneration($demandeId);

        if ($demande === null) {
            return $this->response->setStatusCode(404)->setBody('Demande introuvable.');
        }

        $filters = $this->getFilters();
        $proformaActiveCount = $model->countActiveForDemande($demandeId);
        $proformaSelection = $model->hasSelectionForDemande($demandeId);

        return $this->render('proformas/demande', [
            'title' => 'Proformas de la demande',
            'demande' => $demande,
            'lignes' => $model->getDemandeLines($demandeId),
            'proformas' => $model->getProformasForDemande($demandeId, $filters),
            'filters' => $filters,
            'canGenerate' => $this->canGenerate(),
            'canDecide' => $this->isDg(),
            'etatCree' => ProformaModel::ETAT_CREE,
            'proformaCount' => $model->countForDemande($demandeId),
            'proformaActiveCount' => $proformaActiveCount,
            'proformaSelection' => $proformaSelection,
            'success' => session()->getFlashdata('success'),
            'errors' => session()->getFlashdata('errors') ?? [],
        ]);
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

        if ($model->countActiveForDemande($demandeId) > 0 || $model->hasSelectionForDemande($demandeId)) {
            return redirect()->to(site_url('proformas'))
                ->with('errors', ['demande' => 'Des proformas sont déjà en consultation pour cette demande.']);
        }

        return $this->render('proformas/create', [
            'title' => 'Générer les proformas',
            'demande' => $demande,
            'lignes' => $model->getDemandeLines($demandeId),
            'fournisseurs' => $model->getFournisseurs(),
            'nombreFournisseurs' => (int) config('Proforma')->nombreFournisseurs,
            'success' => session()->getFlashdata('success'),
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
            'canDecide' => $this->isDg(),
            'etatCree' => ProformaModel::ETAT_CREE,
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

        if (($proforma['etat'] ?? '') !== ProformaModel::ETAT_CREE) {
            return redirect()->to(site_url('proformas/' . $id))
                ->with('errors', ['proforma' => 'Cette consultation est clôturée : le proforma n’est plus modifiable.']);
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
        $proforma = $model->findForUser($id, $userId, true);

        if ($proforma === null) {
            return $this->forbidden();
        }

        if (($proforma['etat'] ?? '') !== ProformaModel::ETAT_CREE) {
            return redirect()->to(site_url('proformas/' . $id))
                ->with('errors', ['proforma' => 'Cette consultation est clôturée : le proforma n’est plus modifiable.']);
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

    public function configuration(): string|ResponseInterface
    {
        if (! $this->isDg()) {
            return $this->forbidden();
        }

        $model = new ProformaConfigModel();

        return $this->render('proformas/configuration', [
            'title' => 'Configuration de la comparaison',
            'poids' => $model->getWeights(),
            'success' => session()->getFlashdata('success'),
            'errors' => session()->getFlashdata('errors') ?? [],
        ]);
    }

    public function saveConfiguration(): ResponseInterface
    {
        if (! $this->isDg()) {
            return $this->forbidden();
        }

        $model = new ProformaConfigModel();
        $saved = $model->saveWeights(
            $this->request->getPost('poids_prix'),
            $this->request->getPost('poids_delai'),
            $this->request->getPost('poids_paiement'),
        );

        if (! $saved) {
            return redirect()->to(site_url('proformas/configuration'))
                ->with('errors', $model->getErrors())
                ->withInput();
        }

        return redirect()->to(site_url('proformas/configuration'))
            ->with('success', 'Les pondérations ont été enregistrées. Les comparaisons sont recalculées avec ces valeurs.');
    }

    public function compare(int $demandeId): string|ResponseInterface
    {
        if (! $this->isDg()) {
            return $this->forbidden();
        }

        $model = new ProformaModel();
        $comparison = $model->compareProformas($demandeId);

        if ($comparison === null) {
            return $this->response->setStatusCode(404)->setBody('Demande introuvable.');
        }

        return $this->render('proformas/compare', [
            'title' => 'Comparaison des offres',
            'comparison' => $comparison,
            'success' => session()->getFlashdata('success'),
            'errors' => session()->getFlashdata('errors') ?? [],
        ]);
    }

    public function approve(int $demandeId): ResponseInterface
    {
        return $this->decide($demandeId, 'approuver');
    }

    public function reject(int $demandeId): ResponseInterface
    {
        return $this->decide($demandeId, 'refuser');
    }

    public function relaunch(int $demandeId): ResponseInterface
    {
        if (! $this->isDg()) {
            return $this->forbidden();
        }

        $model = new ProformaModel();

        if (! $model->relaunchConsultation($demandeId)) {
            return redirect()->to(site_url('proformas/comparer/' . $demandeId))
                ->with('errors', $model->getErrors());
        }

        return redirect()->to(site_url('proformas/generer/' . $demandeId))
            ->with('success', 'La consultation a été relancée. Sélectionnez de nouveaux fournisseurs.');
    }

    private function decide(int $demandeId, string $decision): ResponseInterface
    {
        if (! $this->isDg()) {
            return $this->forbidden();
        }

        $proformaId = filter_var($this->request->getPost('id_proforma'), FILTER_VALIDATE_INT);

        if ($proformaId === false || $proformaId < 1) {
            return redirect()->to(site_url('proformas/comparer/' . $demandeId))
                ->with('errors', ['decision' => 'Le proforma sélectionné est invalide.']);
        }

        $model = new ProformaModel();

        if (! $model->decideProforma($demandeId, (int) $proformaId, $decision)) {
            return redirect()->to(site_url('proformas/comparer/' . $demandeId))
                ->with('errors', $model->getErrors());
        }

        $message = $decision === 'approuver'
            ? 'Le proforma sélectionné a été approuvé et clôturé. Les autres offres ont été annulées.'
            : 'Le proforma sélectionné a été refusé. La demande d’achat a été annulée.';

        return redirect()->to(site_url('proformas/comparer/' . $demandeId))
            ->with('success', $message);
    }

    /**
     * @return array{q: string, date_debut: ?string, date_fin: ?string}
     */
    private function getFilters(): array
    {
        $q = trim((string) $this->request->getGet('q'));
        $debut = trim((string) $this->request->getGet('date_debut'));
        $fin = trim((string) $this->request->getGet('date_fin'));

        $isDate = static fn (string $value): bool => preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1;

        return [
            'q' => $q,
            'date_debut' => $isDate($debut) ? $debut : null,
            'date_fin' => $isDate($fin) ? $fin : null,
        ];
    }

    private function isEntreprise(): bool
    {
        return strcasecmp((string) session()->get('user_type'), 'Entreprise') === 0;
    }

    private function isDg(): bool
    {
        return $this->isEntreprise()
            && strtolower((string) session()->get('user_role')) === 'dg';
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
