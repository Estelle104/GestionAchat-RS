<?php

namespace App\Models;

use CodeIgniter\Model;

class ProformatModelFilleBDC extends Model
{
    protected $table = 'proformas_filles';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['id_proforma', 'id_demande_fille', 'prix_unitaire', 'montant_fille'];
}
