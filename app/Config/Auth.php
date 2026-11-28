<?php
/**
 * @package     Callcentre Management
 * @author      Alwyn C. Joubert
 * @title       IT operations manager
 * @copyright   Copyright (c) 2024
 * @license     Proprietary License
 */
declare(strict_types=1);
namespace Config;
class Auth extends \CodeIgniter\Shield\Config\Auth
{
    public bool $allowRegistration = false;
    public bool $allowMagicLinkLogins = false;
    public int $minimumPasswordLength = 12;
    public function __construct()
    {
        parent::__construct();
        $this->views['login'] = 'auth/login';
        $this->redirects['login'] = '/';
        $this->sessionConfig['allowRemembering'] = false;
    }
}

// Colossians 3:23 - Whatever you do, work at it with all your heart.
