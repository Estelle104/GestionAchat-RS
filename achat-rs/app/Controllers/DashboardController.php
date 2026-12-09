<?php

namespace App\Controllers;

class DashboardController extends BaseController
{
    public function index()
    {
        $data = [
            'title' => 'Tableau de bord',
            'nomUtilisateur' => 'Estelle',
            'roleUtilisateur' => 'Administrateur'
        ];

        return view('dashboard/index', $data);
    }
}