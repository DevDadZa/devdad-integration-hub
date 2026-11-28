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
use CodeIgniter\Config\BaseService;
use App\Integration\{Vault, Gateway};
class Services extends BaseService
{
    public static function integrationVault(bool $getShared = true): Vault
    {
        if ($getShared) return static::getSharedInstance('integrationVault');
        return new Vault(WRITEPATH . 'private/integrations.vault', static fn () => service('encrypter'));
    }
    public static function integrationGateway(bool $getShared = true): Gateway
    {
        if ($getShared) return static::getSharedInstance('integrationGateway');
        return new Gateway(static::integrationVault());
    }
}

// Colossians 3:23 - Whatever you do, work at it with all your heart.
