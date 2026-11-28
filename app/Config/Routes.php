<?php
/**
 * @package     Callcentre Management
 * @author      Alwyn C. Joubert
 * @title       IT operations manager
 * @copyright   Copyright (c) 2024
 * @license     Proprietary License
 */
use CodeIgniter\Router\RouteCollection;
$routes->setAutoRoute(false);
$routes->get('login', 'Login::loginView', ['filter' => 'auth-rates', 'as' => 'login']);
$routes->post('login', 'Login::loginAction', ['filter' => 'auth-rates']);
service('auth')->routes($routes, ['only' => ['auth-actions']]);
$routes->post('logout', 'Hub::logout', ['filter' => 'session', 'as' => 'logout']);
$routes->group('', ['filter' => ['session', 'whatsapp-admin', 'csrf']], static function (RouteCollection $routes) {
    $routes->get('/', 'Hub::index');
    $routes->get('integrations/(:segment)', 'Hub::setup/$1');
    $routes->post('integrations/(:segment)', 'Hub::save/$1');
    $routes->post('integrations/(:segment)/test', 'Hub::test/$1');
    $routes->post('integrations/telegram/webhook', 'Hub::registerTelegramWebhook');
    $routes->get('admin/whatsapp', 'Hub::qr');
    $routes->post('admin/whatsapp/connect', 'Hub::connectWhatsApp');
    $routes->post('admin/whatsapp/logout', 'Hub::disconnectWhatsApp');
});
$routes->post('webhooks/telegram', 'Incoming::telegram');
$routes->post('webhooks/whatsapp', 'Incoming::whatsapp');

// Colossians 3:23 - Whatever you do, work at it with all your heart.
