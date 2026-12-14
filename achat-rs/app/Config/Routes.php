<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'AuthController::index');
$routes->get('login', 'AuthController::index');
$routes->post('login', 'AuthController::authenticate');
$routes->post('logout', 'AuthController::logout');
$routes->get('dashboard', 'DashboardController::index' , ['filter' => ['auth']]);
$routes->get('stocks', 'Home::stock', ['filter' => ['auth']]);

$routes->group('produits', ['filter' => ['auth', 'role:manager,stock']], static function ($routes): void {
    $routes->get('/', 'ProduitController::index');
    $routes->get('nouveau', 'ProduitController::create');
    $routes->post('/', 'ProduitController::store');
    $routes->get('(:num)/modifier', 'ProduitController::edit/$1');
    $routes->post('(:num)/modifier', 'ProduitController::update/$1');
    $routes->post('(:num)/supprimer', 'ProduitController::delete/$1');
});

$routes->group('fournisseurs', ['filter' => ['auth', 'role:manager,dg']], static function ($routes): void {
    $routes->get('/', 'FournisseurController::index');
});

$routes->group('demandes', ['filter' => 'auth'], static function ($routes): void {
    $routes->get('/', 'DemandeAchatController::index', ['filter' => 'role:manager,stock,finance,dg']);
    $routes->get('nouvelle', 'DemandeAchatController::create', ['filter' => 'role:manager']);
    $routes->post('previsualiser', 'DemandeAchatController::preview', ['filter' => 'role:manager']);
    $routes->post('reviser', 'DemandeAchatController::revise', ['filter' => 'role:manager']);
    $routes->post('confirmer', 'DemandeAchatController::confirm', ['filter' => 'role:manager']);
    $routes->get('(:num)', 'DemandeAchatController::show/$1', ['filter' => 'role:manager,stock,finance,dg']);
    $routes->get('(:num)/modifier', 'DemandeAchatController::edit/$1', ['filter' => 'role:manager']);
    $routes->post('(:num)/annuler', 'DemandeAchatController::cancel/$1', ['filter' => 'role:manager']);
    $routes->post('(:num)/approuver', 'DemandeAchatController::approve/$1', ['filter' => 'role:stock,finance,dg']);
    $routes->post('(:num)/refuser', 'DemandeAchatController::refuse/$1', ['filter' => 'role:stock,finance,dg']);
});

$routes->group('proformas', ['filter' => ['auth']], static function ($routes): void {
    $routes->get('/', 'ProformaController::index');
    $routes->get('generer/(:num)', 'ProformaController::create/$1');
    $routes->post('generer/(:num)', 'ProformaController::store/$1');
    $routes->get('demande/(:num)', 'ProformaController::demande/$1');
    $routes->get('(:num)/remplir', 'ProformaController::fill/$1');
    $routes->post('(:num)/remplir', 'ProformaController::submit/$1');
    $routes->get('(:num)', 'ProformaController::show/$1');
});

$routes->group('proformas', ['filter' => ['auth', 'roles:DG']], static function ($routes): void {
    $routes->get('configuration', 'ProformaController::configuration');
    $routes->post('configuration/enregistrer', 'ProformaController::saveConfiguration');
    $routes->get('comparer/(:num)', 'ProformaController::compare/$1');
    $routes->post('comparer/(:num)/approuver', 'ProformaController::approve/$1');
    $routes->post('comparer/(:num)/refuser', 'ProformaController::reject/$1');
    $routes->post('comparer/(:num)/relancer', 'ProformaController::relaunch/$1');
});

$routes->group('commandes', ['filter' => ['auth', 'roles:Commerce,Finance']], static function ($routes): void {
    $routes->get('/', 'BonCommandeController::index');
    $routes->post('creer', 'BonCommandeController::create');
    $routes->get('(:num)', 'BonCommandeController::show/$1');
});

$routes->group('receptions', ['filter' => ['auth', 'roles:Stock']], static function ($routes): void {
    $routes->get('/', 'ReceptionController::index');
    $routes->get('nouvelle/(:num)', 'ReceptionController::create/$1');
    $routes->post('enregistrer', 'ReceptionController::store');
    $routes->get('fiche/(:num)', 'ReceptionController::fiche/$1');
    $routes->post('retours/(:num)/valider', 'ReceptionController::validateReturn/$1');
});

$routes->group('factures', ['filter' => ['auth', 'roles:Manager,Stock,Finance,DG']], static function ($routes): void {
    $routes->get('/', 'FactureController::index');
    $routes->get('(:num)/payer', 'FactureController::paymentForm/$1', ['filter' => 'roles:Finance']);
    $routes->post('(:num)/payer', 'FactureController::pay/$1', ['filter' => 'roles:Finance']);
    $routes->get('(:num)', 'FactureController::show/$1');
});

$routes->group('livraisons', ['filter' => ['auth']], static function ($routes): void {
    $routes->get('/', 'LivraisonController::index');
    $routes->get('nouvelle/(:num)', 'LivraisonController::create/$1');
    $routes->post('enregistrer', 'LivraisonController::store');
    $routes->get('(:num)', 'LivraisonController::show/$1');
});

