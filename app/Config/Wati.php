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
class Wati extends \DevDad\Wati\Config\Wati
{
    public function __construct()
    {
        parent::__construct();
        $values = service('integrationVault')->values('wati');
        foreach ($values as $key => $value) if ($key !== 'enabled' && property_exists($this, $key)) $this->$key = $value;
        if (!$values['enabled']) {
            $this->apiToken = '';
        }
    }
}

// Colossians 3:23 - Whatever you do, work at it with all your heart.
