<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'AuthController::index');
$routes->get('login', 'AuthController::index');
$routes->post('login', 'AuthController::authenticate');
$routes->post('logout', 'AuthController::logout');
$routes->get('dashboard', 'DashboardController::index', ['filter' => 'auth']);

$routes->group('demandes', ['filter' => 'auth'], static function ($routes): void {
    $routes->get('/', 'DemandeAchatController::index');
    $routes->get('nouvelle', 'DemandeAchatController::create');
    $routes->post('previsualiser', 'DemandeAchatController::preview');
    $routes->post('reviser', 'DemandeAchatController::revise');
    $routes->post('confirmer', 'DemandeAchatController::confirm');
    $routes->get('(:num)', 'DemandeAchatController::show/$1');
    $routes->get('(:num)/modifier', 'DemandeAchatController::edit/$1');
    $routes->post('(:num)/supprimer', 'DemandeAchatController::delete/$1');
});