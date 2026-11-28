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
class OpenAI extends \DevDad\OpenAI\Config\OpenAI
{
    public function __construct()
    {
        parent::__construct();
        $values = service('integrationVault')->values('openai');
        foreach ($values as $key => $value) if ($key !== 'enabled' && property_exists($this, $key)) $this->$key = $value;
        if (!$values['enabled']) {
            $this->apiKey = '';
        }
    }
}

// Colossians 3:23 - Whatever you do, work at it with all your heart.
