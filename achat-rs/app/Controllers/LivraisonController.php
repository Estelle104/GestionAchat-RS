<?php

namespace App\Controllers;

use App\Models\LivraisonModel;
use CodeIgniter\HTTP\ResponseInterface;

class LivraisonController extends BaseController
{
    public function index(): string|ResponseInterface
    {
        if (! $this->isSupplier()) return $this->forbidden();
        $model = new LivraisonModel();
        return view('livraisons/index', [
            'title' => 'Bons de livraison', 'nomUtilisateur' => session()->get('user_name'),
            'roleUtilisateur' => session()->get('user_role'), 'commandes' => $model->getOrdersForSupplier((int) session()->get('user_id')),
            'livraisons' => $model->getDeliveriesForSupplier((int) session()->get('user_id')),
            'success' => session()->getFlashdata('success'), 'error' => session()->getFlashdata('error'),
        ]);
    }

    public function create(int $orderId): string|ResponseInterface
    {
        if (! $this->isSupplier()) return $this->forbidden();
        $order = (new LivraisonModel())->getOrderForSupplier($orderId, (int) session()->get('user_id'));
        if ($order === null) return $this->response->setStatusCode(404)->setBody('Bon de commande introuvable.');
        return view('livraisons/form', ['title' => 'Créer un bon de livraison', 'nomUtilisateur' => session()->get('user_name'), 'roleUtilisateur' => session()->get('user_role'), 'order' => $order, 'error' => session()->getFlashdata('error')]);
    }

    public function store(): ResponseInterface
    {
        if (! $this->isSupplier()) return $this->forbidden();
        $post = $this->request->getPost();
        $quantities = is_array($post['quantites'] ?? null) ? $post['quantites'] : [];
        $id = filter_var($post['id_bon_commande'] ?? null, FILTER_VALIDATE_INT);
        $date = trim((string) ($post['date_livraison'] ?? ''));
        $deliveryId = $id === false ? false : (new LivraisonModel())->createForSupplier((int) $sessionId = (int) session()->get('user_id'), (int) $id, trim((string) ($post['libelle'] ?? '')), $date, $quantities);
        if ($deliveryId === false) return redirect()->back()->withInput()->with('error', 'La livraison est invalide ou dépasse les quantités commandées.');
        return redirect()->to(site_url('livraisons/' . $deliveryId))->with('success', 'Le bon de livraison a été créé.');
    }

    public function show(int $id): string|ResponseInterface
    {
        if (! $this->isSupplier()) return $this->forbidden();
        $delivery = (new LivraisonModel())->findForSupplier($id, (int) session()->get('user_id'));
        if ($delivery === null) return $this->response->setStatusCode(404)->setBody('Bon de livraison introuvable.');
        return view('livraisons/show', ['title' => 'Bon de livraison', 'nomUtilisateur' => session()->get('user_name'), 'roleUtilisateur' => session()->get('user_role'), 'livraison' => $delivery, 'success' => session()->getFlashdata('success')]);
    }

    private function isSupplier(): bool
    {
        return strtolower((string) session()->get('user_type')) === 'fournisseur';
    }

    private function forbidden(): ResponseInterface
    {
        return $this->response->setStatusCode(403)->setBody('L’accès aux bons de livraison est réservé aux fournisseurs.');
    }
}
