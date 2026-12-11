<?php

namespace App\Controllers;

use App\Models\DemandeAchatModel;
use App\Models\ProduitModel;
use App\Models\ProformaModel;
use CodeIgniter\HTTP\ResponseInterface;

class DemandeAchatController extends BaseController
{
    public function index(): string|ResponseInterface
    {
        $model = new DemandeAchatModel();

        if (
            $this->isCurrentUserStockResponsible()
            || $this->isCurrentUserFinanceResponsible()
            || $this->isCurrentUserDgResponsible()
        ) {
            return $this->render('demandes/validation_demande', [
                'title' => 'Demandes à traiter',
                'demandes' => $model->getDemandesEtats('Créé', (string) session()->get('user_role')),
                'success' => session()->getFlashdata('success'),
                'errors' => session()->getFlashdata('errors') ?? [],
            ]);
        }

        if (! $this->isCurrentUserManager()) {
            return $this->forbidden();
        }

        return $this->render('demandes/index', [
            'title' => 'Demandes d’achat',
            'demandes' => $model->getDemandesForUser((int) session()->get('user_id')),
            'success' => session()->getFlashdata('success'),
            'errors' => session()->getFlashdata('errors') ?? [],
        ]);
    }

    public function create(): string|ResponseInterface
    {
        helper('form');
        return $this->renderForm([], [['id_produit' => '', 'qte' => '']], null, 'Nouvelle demande d’achat');
    }

    public function edit(int $id): string|ResponseInterface
    {
        helper('form');
        $model = new DemandeAchatModel();
        $demande = $model->findOwnedDemande($id, (int) session()->get('user_id'));

        if ($demande === null) {
            return $this->response->setStatusCode(404)->setBody('Demande introuvable.');
        }

        if (! $model->isEditableStatus($demande['etat'])) {
            return redirect()->to(site_url('demandes/' . $id))
                ->with('errors', ['demande' => 'Seules les demandes à l’état « Créé » ou « Modifié » peuvent être modifiées.']);
        }

        $main = [
            'libelle' => $demande['libelle'],
            'description' => $demande['description'],
            'date_livraison' => $demande['date_livraison'],
        ];
        $lines = array_map(
            static fn (array $line): array => [
                'id_produit' => $line['id_produit'],
                'qte' => $line['qte'],
            ],
            $model->getLinesForDemande($id),
        );

        return $this->renderForm($main, $lines, $id, 'Modifier la demande');
    }

    public function preview(): string|ResponseInterface
    {
        [$main, $lines, $id, $idError] = $this->getPostedData();

        $model = new DemandeAchatModel();
        $errors = array_merge(
            $model->validateDataDemande($main),
            $model->validateDataDemandeFille($lines),
        );
        if ($idError !== null) {
            $errors['demande'] = $idError;
        }

        if ($id !== null) {
            $demande = $model->findOwnedDemande($id, (int) session()->get('user_id'));
            if ($demande === null || ! $model->isEditableStatus($demande['etat'])) {
                $errors['demande'] = 'Cette demande n’est plus modifiable.';
            }
        }

        if ($errors !== []) {
            $returnUrl = $id === null ? site_url('demandes/nouvelle') : site_url('demandes/' . $id . '/modifier');
            return redirect()->to($returnUrl)->withInput()->with('errors', $errors);
        }

        $draft = [
            'id' => $id,
            'main' => $model->getValidatedMain(),
            'lines' => $model->getValidatedLines(),
        ];
        $products = (new ProduitModel())->findByIds(
            array_column($draft['lines'], 'id_produit'),
        );

        return $this->render('demandes/confirm', [
            'title' => 'Confirmer la demande',
            'draft' => $draft,
            'products' => $products,
        ]);
    }

    public function confirm(): ResponseInterface
    {
        [$main, $lines, $id, $idError] = $this->getPostedData();
        $model = new DemandeAchatModel();
        $userId = (int) session()->get('user_id');
        $errors = array_merge(
            $model->validateDataDemande($main),
            $model->validateDataDemandeFille($lines),
        );
        if ($idError !== null) {
            $errors['demande'] = $idError;
        }

        if ($id !== null) {
            $demande = $model->findOwnedDemande($id, $userId);
            if ($demande === null || ! $model->isEditableStatus($demande['etat'])) {
                $errors['demande'] = 'Cette demande n’est plus modifiable.';
            }
        }

        if ($errors !== []) {
            $returnUrl = $id === null ? site_url('demandes/nouvelle') : site_url('demandes/' . $id . '/modifier');
            return redirect()->to($returnUrl)->withInput()->with('errors', $errors);
        }

        if ($id === null) {
            $id = $model->createDemande($main, $lines, $userId);
        } else {
            $updated = $model->updateDemande($id, $userId, $main, $lines);
            if ($updated) {
                return redirect()->to(site_url('demandes/' . $id))
                    ->with('success', 'La demande a été modifiée.');
            }
            $id = false;
        }

        if ($id === false) {
            $returnUrl = $this->request->getPost('id_demande') === null
                ? site_url('demandes/nouvelle')
                : site_url('demandes/' . (int) $this->request->getPost('id_demande') . '/modifier');
            return redirect()->to($returnUrl)->withInput()->with('errors', $model->getErrors());
        }

        return redirect()->to(site_url('demandes/' . $id))
            ->with('success', 'La demande a été créée.');
    }

    public function revise(): ResponseInterface
    {
        [, , $id, $idError] = $this->getPostedData();
        if ($idError !== null) {
            return redirect()->to(site_url('demandes/nouvelle'))
                ->with('errors', ['demande' => $idError]);
        }

        if ($id !== null) {
            $model = new DemandeAchatModel();
            $demande = $model->findOwnedDemande($id, (int) session()->get('user_id'));
            if ($demande === null || ! $model->isEditableStatus($demande['etat'])) {
                return redirect()->to(site_url('demandes'))
                    ->with('errors', ['demande' => 'Cette demande n’est plus modifiable.']);
            }
        }

        $returnUrl = $id === null ? site_url('demandes/nouvelle') : site_url('demandes/' . $id . '/modifier');

        return redirect()->to($returnUrl)->withInput();
    }

    public function show(int $id): string|ResponseInterface
    {
        $model = new DemandeAchatModel();
        $validationResponsible = $this->isCurrentUserStockResponsible()
            || $this->isCurrentUserFinanceResponsible()
            || $this->isCurrentUserDgResponsible();
        $manager = $this->isCurrentUserManager();

        if ($validationResponsible) {
            $demande = $model->findDemande($id);
            if ($demande === null || strtolower((string) $demande['etat']) !== 'créé') {
                return $this->response->setStatusCode(404)->setBody('Demande introuvable ou non disponible pour votre service.');
            }
        } elseif ($manager) {
            $demande = $model->findOwnedDemande($id, (int) session()->get('user_id'));
        } else {
            return $this->forbidden();
        }

        if ($demande === null) {
            return $this->response->setStatusCode(404)->setBody('Demande introuvable.');
        }

        $proformaModel = new ProformaModel();
        $proformaCount = $proformaModel->countForDemande($id);
        $proformaActiveCount = $proformaModel->countActiveForDemande($id);
        $proformaSelection = $proformaModel->hasSelectionForDemande($id);
        $peutValider = $validationResponsible
            && $demande['etat'] === 'Créé'
            && ! $model->hasValidationForType($id, (string) session()->get('user_role'));

        return $this->render('demandes/show', [
            'title' => 'Détail de la demande',
            'demande' => $demande,
            'lignes' => $model->getLinesForDemande($id),
            'peutModifier' => $manager && $model->isEditableStatus($demande['etat']),
            'peutGenererProforma' => $demande['etat'] === ProformaModel::ETAT_CLOTURE
                && $proformaActiveCount === 0
                && ! $proformaSelection,
            'proformaCount' => $proformaCount,
            'proformaSelection' => $proformaSelection,
            'peutValider' => $peutValider,
            'estResponsableValidation' => $validationResponsible,
            'success' => session()->getFlashdata('success'),
            'errors' => session()->getFlashdata('errors') ?? [],
        ]);
    }

    public function cancel(int $id): ResponseInterface
    {
        $model = new DemandeAchatModel();
        if (! $model->cancelOwnedDemande($id, (int) session()->get('user_id'))) {
            return redirect()->to(site_url('demandes'))
                ->with('errors', $model->getErrors());
        }

        return redirect()->to(site_url('demandes'))
            ->with('success', 'La demande a été annulée.');
    }

    public function approve(int $id): ResponseInterface
    {
        return $this->saveValidation($id, 'Approuvé', 'La validation a été enregistrée.');
    }

    public function refuse(int $id): ResponseInterface
    {
        return $this->saveValidation($id, 'Refusé', 'La demande a été refusée.');
    }

    private function saveValidation(int $id, string $decision, string $successMessage): ResponseInterface
    {
        $commentaire = $this->request->getPost('commentaire');
        if ($commentaire !== null && ! is_string($commentaire)) {
            return redirect()->to(site_url('demandes'))
                ->with('errors', ['commentaire' => 'Le commentaire est invalide.']);
        }

        $model = new DemandeAchatModel();
        if (! $model->enregistrerValidation(
            $id,
            (int) session()->get('user_id'),
            (string) session()->get('user_role'),
            $decision,
            is_string($commentaire) && trim($commentaire) !== '' ? trim($commentaire) : null,
        )) {
            return redirect()->to(site_url('demandes'))
                ->with('errors', $model->getErrors());
        }

        return redirect()->to(site_url('demandes'))
            ->with('success', $successMessage);
    }

    private function renderForm(array $main, array $lines, ?int $id, string $title): string
    {
        $oldProducts = old('produits');
        $oldQuantities = old('quantites');
        if (is_array($oldProducts) && is_array($oldQuantities)) {
            $lines = [];
            foreach ($oldProducts as $index => $productId) {
                $lines[] = [
                    'id_produit' => $productId,
                    'qte' => $oldQuantities[$index] ?? '',
                ];
            }
        }

        if ($lines === []) {
            $lines = [['id_produit' => '', 'qte' => '']];
        }

        return $this->render('demandes/form', [
            'title' => $title,
            'main' => $main,
            'lines' => $lines,
            'idDemande' => $id,
            'products' => (new ProduitModel())->getAvailableProducts(),
            'errors' => session()->getFlashdata('errors') ?? [],
        ]);
    }

    /**
     * @return array{array<string, mixed>, array<string, mixed>, int|null, string|null}
     */
    private function getPostedData(): array
    {
        $post = $this->request->getPost();
        $id = null;
        $idError = null;

        if (array_key_exists('id_demande', $post)) {
            $rawId = $post['id_demande'];
            $validatedId = is_scalar($rawId) ? filter_var($rawId, FILTER_VALIDATE_INT) : false;
            if ($validatedId === false || $validatedId < 1) {
                $idError = 'L’identifiant de la demande est invalide.';
            } else {
                $id = (int) $validatedId;
            }
        }

        return [
            [
                'libelle' => $post['libelle'] ?? null,
                'description' => $post['description'] ?? null,
                'date_livraison' => $post['date_livraison'] ?? null,
            ],
            [
                'produits' => $post['produits'] ?? null,
                'quantites' => $post['quantites'] ?? null,
            ],
            $id,
            $idError,
        ];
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
            ->setBody('L’accès aux demandes d’achat est réservé aux managers de l’entreprise.');
    }
}
