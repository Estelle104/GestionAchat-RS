<?php

namespace App\Models;

use CodeIgniter\Model;

class ReceptionFilleDetailModel extends Model
{
    protected $table = 'receptions_filles_details';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'id_reception_fille',
        'quantite',
        'id_etat',
        'id_anomalie',
    ];
}
