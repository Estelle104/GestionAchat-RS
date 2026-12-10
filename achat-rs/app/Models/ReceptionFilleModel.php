<?php

namespace App\Models;

use CodeIgniter\Model;

class ReceptionFilleModel extends Model
{
    protected $table = 'receptions_filles';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'id_reception',
        'id_livraison_fille',
        'quantite_recu',
    ];
}
