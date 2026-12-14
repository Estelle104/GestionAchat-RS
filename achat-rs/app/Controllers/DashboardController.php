<?php

namespace App\Controllers;

use App\Models\DashboardModel;

class DashboardController extends BaseController
{
    public function index(): string
    {
        $user = session()->get();

        $dashboard = new DashboardModel();
        $data = [
            'title' => 'Tableau de bord',
            'nomUtilisateur' => $user['user_name'],
            'roleUtilisateur' => $user['user_role'],
            'overview' => $dashboard->getOverview(),
            'recentDemandes' => $dashboard->getRecentDemandes(),
        ];

        return view('dashboard/index', $data);
    }
}
