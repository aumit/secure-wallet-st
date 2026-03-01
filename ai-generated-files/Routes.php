<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// --------------------------------------------------------------------------
// Public routes (no JWT required)
// --------------------------------------------------------------------------
$routes->post('api/login', 'API\AuthController::login');

// --------------------------------------------------------------------------
// Protected routes (JwtAuthFilter applied via Config/Filters.php)
// --------------------------------------------------------------------------
$routes->group('api', ['filter' => 'jwtauth'], function ($routes) {

    // Users — read only
    $routes->get('users', 'API\UserController::index');

    // Wallet — balance & operations
    $routes->get('wallet/(:num)',                    'API\WalletController::balance/$1');
    $routes->post('wallet/credit',                   'API\WalletController::credit');
    $routes->post('wallet/debit',                    'API\WalletController::debit');
    $routes->get('wallet/(:num)/transactions',       'API\WalletController::transactions/$1');
});
