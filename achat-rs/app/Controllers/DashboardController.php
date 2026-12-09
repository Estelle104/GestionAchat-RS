<?php

namespace App\Controllers;

class DashboardController extends BaseController
{
    public function index(): string
    {
        $user = session()->get();

        $data = [
            'title' => 'Tableau de bord',
            'nomUtilisateur' => $user['user_name'],
            'roleUtilisateur' => $user['user_role'],
        ];

        return view('dashboard/index', $data);
    }
}