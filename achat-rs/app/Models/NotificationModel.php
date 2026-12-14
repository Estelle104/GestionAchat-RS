<?php

namespace App\Models;

use CodeIgniter\Model;
use App\Models\ProformatModelBDC;
use App\Models\LivraisonModel;

class NotificationModel extends Model
{
    /** @return array<string, int> */
    public function forCurrentUser(): array
    {
        $db = $this->db;
        $type = strtolower(trim((string) session()->get('user_type')));
        $role = strtolower(trim((string) session()->get('user_role')));
        $userId = (int) session()->get('user_id');
        $notifications = [];

        if ($type === 'fournisseur') {
            $notifications['proformas'] = (int) $db->table('proformas p')
                ->join('etat_global e', 'e.id = p.id_etat')
                ->where('p.id_fournisseur', $userId)
                ->whereNotIn('e.libelle', ['Clôturé', 'Refusé', 'Annulé'])
                ->where('p.date_livraison IS NULL', null, false)
                ->countAllResults();
            // Même source que la page fournisseur : bons de commande sans livraison.
            $notifications['livraisons'] = count((new LivraisonModel())->getOrdersForSupplier($userId));
            return $notifications;
        }

        if ($type !== 'entreprise') return $notifications;

        if (in_array($role, ['stock', 'finance', 'dg'], true)) {
            $validation = $role === 'dg' ? 'Dg' : ucfirst($role);
            $notifications['demandes'] = (int) $db->table('demandes d')
                ->join('etat_global e', 'e.id = d.id_etat')
                ->whereIn('e.libelle', ['Créé', 'Modifié'])
                ->where("NOT EXISTS (SELECT 1 FROM validations_demandes v JOIN type_validations tv ON tv.id = v.id_type_validation WHERE v.id_demande = d.id AND tv.libelle = " . $db->escape($validation) . ")", null, false)
                ->countAllResults();
        }

        if ($role === 'dg') {
            $notifications['proformas'] = (int) $db->table('proformas p')
                ->join('etat_global e', 'e.id = p.id_etat')
                ->whereIn('e.libelle', ['Créé', 'Modifié'])
                ->where('p.date_livraison IS NOT NULL', null, false)
                ->countAllResults();
        }

        if (in_array($role, ['commerce', 'finance'], true)) {
            // Réutilise exactement les mêmes règles que la page Commandes :
            // état du proforma, validation DG et absence de bon déjà créé.
            $notifications['commandes'] = count((new ProformatModelBDC())->getApprovedForOrder());
        }

        if ($role === 'finance') {
            $notifications['factures'] = (int) $db->table('factures f')
                ->join('etat_global e', 'e.id = f.id_etat')
                ->where('e.libelle', 'Créé')
                ->countAllResults();
        }

        if ($role === 'stock') {
            $notifications['receptions'] = (int) $db->table('livraisons l')
                ->join('etat_global e', 'e.id = l.id_etat')
                ->whereIn('e.libelle', ['Créé', 'Clôturé'])->countAllResults();
        }

        return $notifications;
    }
}
