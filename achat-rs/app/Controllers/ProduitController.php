<?php

namespace App\Controllers;

use App\Models\ProduitModel;
use CodeIgniter\HTTP\ResponseInterface;

class ProduitController extends BaseController
{
    public function index(): string|ResponseInterface
    {
        if (! $this->canManageProducts()) {
            return $this->forbidden();
        }

        $model = new ProduitModel();
        $categories = $model->getCategories();
        $searchInput = $this->request->getGet('q');
        $categoryInput = $this->request->getGet('categorie');
        $search = '';
        $categoryId = null;
        $filters = ['q' => '', 'categorie' => ''];
        $errors = session()->getFlashdata('errors') ?? [];

        if ($searchInput !== null) {
            if (! is_string($searchInput)) {
                $errors[] = 'Le texte de recherche est invalide.';
            } else {
                $search = trim($searchInput);
                $filters['q'] = $search;
            }
        }

        if ($categoryInput !== null && $categoryInput !== '') {
            $parsedCategoryId = is_scalar($categoryInput)
                ? filter_var($categoryInput, FILTER_VALIDATE_INT)
                : false;
            $categoryIds = array_map(
                static fn (array $category): int => (int) $category['id'],
                $categories,
            );

            if ($parsedCategoryId === false || ! in_array((int) $parsedCategoryId, $categoryIds, true)) {
                $errors[] = 'La catégorie sélectionnée est invalide.';
            } else {
                $categoryId = (int) $parsedCategoryId;
                $filters['categorie'] = (string) $categoryId;
            }
        }

        return view('produits/index', [
            'title' => 'Catalogue des produits',
            'nomUtilisateur' => session()->get('user_name'),
            'roleUtilisateur' => session()->get('user_role'),
            'produits' => $model->getAllProducts($search, $categoryId),
            'categories' => $categories,
            'filters' => $filters,
            'success' => session()->getFlashdata('success'),
            'errors' => $errors,
        ]);
    }

    public function create(): string|ResponseInterface
    {
        if (! $this->canManageProducts()) {
            return $this->forbidden();
        }

        return $this->renderForm();
    }

    public function store(): ResponseInterface
    {
        if (! $this->canManageProducts()) {
            return $this->forbidden();
        }

        $model = new ProduitModel();
        $id = $model->saveProduct(null, $this->request->getPost('libelle'), $this->request->getPost('id_categorie'));

        if ($id === false) {
            return redirect()->to(site_url('produits/nouveau'))
                ->withInput()
                ->with('errors', array_values($model->getErrors()));
        }

        return redirect()->to(site_url('produits'))
            ->with('success', 'Le produit a été créé.');
    }

    public function edit(int $id): string|ResponseInterface
    {
        if (! $this->canManageProducts()) {
            return $this->forbidden();
        }

        $model = new ProduitModel();
        $produit = $model->findProduct($id);
        if ($produit === null) {
            return $this->response->setStatusCode(404)->setBody('Produit introuvable.');
        }

        return $this->renderForm($produit);
    }

    public function update(int $id): ResponseInterface
    {
        if (! $this->canManageProducts()) {
            return $this->forbidden();
        }

        $model = new ProduitModel();
        if ($model->saveProduct($id, $this->request->getPost('libelle'), $this->request->getPost('id_categorie')) === false) {
            return redirect()->to(site_url('produits/' . $id . '/modifier'))
                ->withInput()
                ->with('errors', array_values($model->getErrors()));
        }

        return redirect()->to(site_url('produits'))
            ->with('success', 'Le produit a été modifié.');
    }

    public function delete(int $id): ResponseInterface
    {
        if (! $this->canManageProducts()) {
            return $this->forbidden();
        }

        $model = new ProduitModel();
        if (! $model->deleteProduct($id)) {
            return redirect()->to(site_url('produits'))
                ->with('errors', array_values($model->getErrors()));
        }

        return redirect()->to(site_url('produits'))
            ->with('success', 'Le produit a été supprimé.');
    }

    /**
     * @param array<string, mixed>|null $produit
     */
    private function renderForm(?array $produit = null): string
    {
        return view('produits/form', [
            'title' => $produit === null ? 'Nouveau produit' : 'Modifier le produit',
            'nomUtilisateur' => session()->get('user_name'),
            'roleUtilisateur' => session()->get('user_role'),
            'produit' => $produit,
            'categories' => (new ProduitModel())->getCategories(),
            'errors' => session()->getFlashdata('errors') ?? [],
        ]);
    }

    private function canManageProducts(): bool
    {
        return $this->isCurrentUserEntreprise()
            && ($this->isCurrentUserManager() || $this->isCurrentUserStockResponsible());
    }

    private function forbidden(): ResponseInterface
    {
        return $this->response->setStatusCode(403)->setBody('La gestion des produits est réservée aux rôles Manager et Stock.');
    }
}
