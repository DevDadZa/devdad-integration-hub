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
class AuthRoutes extends \CodeIgniter\Shield\Config\AuthRoutes
{
    public function __construct()
    {
        parent::__construct();
        foreach ($this->routes['login'] as &$route) $route[4] = ['filter' => 'auth-rates'];
    }
}

// Colossians 3:23 - Whatever you do, work at it with all your heart.
