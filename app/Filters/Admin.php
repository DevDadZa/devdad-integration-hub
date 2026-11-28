<?php
/**
 * @package     Callcentre Management
 * @author      Alwyn C. Joubert
 * @title       IT operations manager
 * @copyright   Copyright (c) 2024
 * @license     Proprietary License
 */
declare(strict_types=1);
namespace App\Filters;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\{RequestInterface, ResponseInterface};
final class Admin implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (!auth()->loggedIn() || auth()->user()->isBanned()) return redirect()->to(site_url('login'));
        if (auth()->getAuthenticator()->hasAction()) return redirect()->to(site_url('auth/a/show'));
        if (!auth()->user()->active || !auth()->user()->inGroup('admin')) return service('response')->setStatusCode(403)->setBody('Administrator access required.');
    }
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}

// Colossians 3:23 - Whatever you do, work at it with all your heart.
