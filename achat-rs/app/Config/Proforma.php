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

    /**
     * Pondérations du score multicritère (valeurs de repli).
     * La configuration enregistrée depuis l’interface (table proforma_configuration)
     * prend le pas sur ces valeurs. Leur somme est normalisée à 1 par le modèle.
     * Surchargeables dans .env : proforma.poidsPrix = 0.5, etc.
     */
    public float $poidsPrix = 0.5;

    public float $poidsDelai = 0.3;

    public float $poidsPaiement = 0.2;
}
