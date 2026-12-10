<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'AuthController::index');
$routes->get('login', 'AuthController::index');
$routes->post('login', 'AuthController::authenticate');
$routes->post('logout', 'AuthController::logout');
$routes->get('dashboard', 'DashboardController::index' , ['filter' => ['auth']]);

$routes->group('demandes', ['filter' => ['auth', 'roles:Manager']], static function ($routes): void {
    $routes->get('/', 'DemandeAchatController::index');
    $routes->get('nouvelle', 'DemandeAchatController::create');
    $routes->post('previsualiser', 'DemandeAchatController::preview');
    $routes->post('reviser', 'DemandeAchatController::revise');
    $routes->post('confirmer', 'DemandeAchatController::confirm');
    $routes->get('(:num)', 'DemandeAchatController::show/$1');
    $routes->get('(:num)/modifier', 'DemandeAchatController::edit/$1');
    $routes->post('(:num)/annuler', 'DemandeAchatController::cancel/$1');
});

$routes->group('commandes', ['filter' => ['auth', 'roles:Finance']], static function ($routes): void {
    $routes->get('/', 'BonCommandeController::index');
    $routes->post('creer', 'BonCommandeController::create');
    $routes->get('(:num)', 'BonCommandeController::show/$1');
});

$routes->group('receptions', ['filter' => ['auth', 'roles:Stock']], static function ($routes): void {
    $routes->get('/', 'ReceptionController::index');
    $routes->get('nouvelle/(:num)', 'ReceptionController::create/$1');
    $routes->post('enregistrer', 'ReceptionController::store');
});

$routes->group('livraisons', ['filter' => ['auth']], static function ($routes): void {
    $routes->get('/', 'LivraisonController::index');
    $routes->get('nouvelle/(:num)', 'LivraisonController::create/$1');
    $routes->post('enregistrer', 'LivraisonController::store');
    $routes->get('(:num)', 'LivraisonController::show/$1');
});

