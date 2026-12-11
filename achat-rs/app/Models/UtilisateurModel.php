<?php

namespace App\Models;

use CodeIgniter\Model;

class UtilisateurModel extends Model
{
    protected $table = 'utilisateurs';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'nom',
        'email',
        'mdp',
        'id_type_utilisateur',
        'id_role',
    ];

    /**
     * @return array<string, mixed>|null
     */
    public function findByEmail(string $email): ?array
    {
        return $this->db->table($this->table)
            ->select([
                'utilisateurs.id',
                'utilisateurs.nom',
                'utilisateurs.email',
                'utilisateurs.mdp',
                'utilisateurs.id_role AS role_id',
                'type_utilisateurs.libelle AS type_utilisateur',
                'role_utilisateurs.libelle AS role',
            ])
            ->join('type_utilisateurs', 'type_utilisateurs.id = utilisateurs.id_type_utilisateur')
            ->join('role_utilisateurs', 'role_utilisateurs.id = utilisateurs.id_role')
            ->where('utilisateurs.email', $email)
            ->get()
            ->getRowArray();
    }
}
