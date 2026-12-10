<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Proforma extends BaseConfig
{
    /**
     * Nombre de fournisseurs consultés (proformas générés) par demande.
     * Surchargeable dans .env : proforma.nombreFournisseurs = 3
     */
    public int $nombreFournisseurs = 3;
}
