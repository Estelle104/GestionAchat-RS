<?php

namespace App\Controllers;

use App\Models\UtilisateurModel;
use CodeIgniter\HTTP\RedirectResponse;

class AuthController extends BaseController
{
    public function index(): string|RedirectResponse
    {
        if (session()->has('user_id')) {
            return redirect()->to(site_url('dashboard'));
        }

        return view('auth/login', ['title' => 'Connexion']);
    }

    public function authenticate(): RedirectResponse
    {
        $email = trim((string) $this->request->getPost('email'));
        $password = (string) $this->request->getPost('password');

        if (! $this->validate([
            'email' => 'required|valid_email|max_length[150]',
            'password' => 'required',
        ])) {
            return redirect()->to(site_url('login'))
                ->with('errors', $this->validator->getErrors())
                ->with('oldEmail', $email);
        }

        $user = (new UtilisateurModel())->findByEmail($email);

        if ($user === null || ! password_verify($password, $user['mdp'])) {
            return redirect()->to(site_url('login'))
                ->with('error', 'Adresse e-mail ou mot de passe incorrect.')
                ->with('oldEmail', $email);
        }

        session()->regenerate(true);
        session()->set([
            'user_id' => $user['id'],
            'user_name' => $user['nom'],
            'user_email' => $user['email'],
            'user_type' => $user['type_utilisateur'],
            'user_role' => $user['role'],
            'role_id' => (int) $user['role_id'],
        ]);

        return redirect()->to(site_url('dashboard'));
    }

    public function logout(): RedirectResponse
    {
        session()->destroy();

        return redirect()->to(site_url('login'));
    }
}
