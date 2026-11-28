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
class AuthGroups extends \CodeIgniter\Shield\Config\AuthGroups
{
    public string $defaultGroup = 'user';
    public array $groups = ['admin' => ['title' => 'Administrator', 'description' => 'Manage integrations and run explicit provider actions.'], 'user' => ['title' => 'User', 'description' => 'No administrator access.']];
    public array $permissions = ['integrations.manage' => 'Manage integration credentials and provider actions.'];
    public array $matrix = ['admin' => ['integrations.manage'], 'user' => []];
}

// Colossians 3:23 - Whatever you do, work at it with all your heart.
