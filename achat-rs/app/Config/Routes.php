<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'AuthController::index');
$routes->get('login', 'AuthController::index');
$routes->post('login', 'AuthController::authenticate');
$routes->post('logout', 'AuthController::logout');
$routes->get('dashboard', 'DashboardController::index', ['filter' => 'auth']);

$routes->group('demandes', ['filter' => 'auth'], static function ($routes): void {
    $routes->get('/', 'DemandeAchatController::index', ['filter' => 'role:manager,stock']);
    $routes->get('nouvelle', 'DemandeAchatController::create', ['filter' => 'role:manager']);
    $routes->post('previsualiser', 'DemandeAchatController::preview', ['filter' => 'role:manager']);
    $routes->post('reviser', 'DemandeAchatController::revise', ['filter' => 'role:manager']);
    $routes->post('confirmer', 'DemandeAchatController::confirm', ['filter' => 'role:manager']);
    $routes->get('(:num)', 'DemandeAchatController::show/$1', ['filter' => 'role:manager,stock']);
    $routes->get('(:num)/modifier', 'DemandeAchatController::edit/$1', ['filter' => 'role:manager']);
    $routes->post('(:num)/annuler', 'DemandeAchatController::cancel/$1', ['filter' => 'role:manager']);
    $routes->post('(:num)/approuver', 'DemandeAchatController::approve/$1', ['filter' => 'role:stock']);
    $routes->post('(:num)/refuser', 'DemandeAchatController::refuse/$1', ['filter' => 'role:stock']);
});