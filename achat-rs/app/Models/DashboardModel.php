<?php

namespace App\Models;

use CodeIgniter\Model;

class DashboardModel extends Model
{
    /** @return array<string, int|float> */
    public function getOverview(): array
    {
        $db = $this->db;

        $budget = $db->table('budgets')
            ->select('COALESCE(SUM(montant_initial - montant_engage), 0) AS disponible', false)
            ->get()->getRowArray();

        return [
            'demandes' => (int) $db->table('demandes')->countAllResults(),
            'produits' => (int) $db->table('produits')->countAllResults(),
            'commandes' => (int) $db->table('bons_commandes')->countAllResults(),
            'budget' => (float) ($budget['disponible'] ?? 0),
        ];
    }

    /** @return list<array<string, mixed>> */
    public function getRecentDemandes(int $limit = 5): array
    {
        return $this->db->table('demandes d')
            ->select('d.libelle, d.date_creation, e.libelle AS etat, u.nom AS demandeur')
            ->join('etat_global e', 'e.id = d.id_etat')
            ->join('utilisateurs u', 'u.id = d.id_demandeur')
            ->orderBy('d.date_creation', 'DESC')
            ->limit($limit)
            ->get()->getResultArray();
    }
}
