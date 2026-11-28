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
class WhatsApp extends \DevDad\WhatsApp\Config\WhatsApp
{
    public function __construct()
    {
        parent::__construct();
        $values = service('integrationVault')->values('whatsapp');
        foreach ($values as $key => $value) if ($key !== 'enabled' && property_exists($this, $key)) $this->$key = $value;
        if (!$values['enabled']) {
            $this->apiKey = '';
        }
        $this->adminFilter = 'whatsapp-admin';
    }
}

// Colossians 3:23 - Whatever you do, work at it with all your heart.
