<?php

namespace App\Models;

use CodeIgniter\Model;

class RetourFilleModel extends Model
{
    protected $table = 'retours_filles';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'id_retour',
        'id_reception_fille_details',
        'qte_retour',
    ];
}
