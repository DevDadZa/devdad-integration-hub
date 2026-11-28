<?php
/**
 * @package     Callcentre Management
 * @author      Alwyn C. Joubert
 * @title       IT operations manager
 * @copyright   Copyright (c) 2024
 * @license     Proprietary License
 */
declare(strict_types=1);
namespace App\Controllers;
final class Login extends \CodeIgniter\Shield\Controllers\LoginController
{
    public function loginAction(): \CodeIgniter\HTTP\RedirectResponse
    {
        $response = parent::loginAction();
        // Our login form deliberately never repopulates password or submitted input.
        session()->remove('_ci_old_input');
        return $response;
    }
}
// Colossians 3:23 - Whatever you do, work at it with all your heart.
