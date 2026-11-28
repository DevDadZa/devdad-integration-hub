<?php
/**
 * @package     Callcentre Management
 * @author      Alwyn C. Joubert
 * @title       IT operations manager
 * @copyright   Copyright (c) 2024
 * @license     Proprietary License
 */
declare(strict_types=1);
namespace App\Commands;
use CodeIgniter\CLI\{BaseCommand, CLI};
final class HubInit extends BaseCommand
{
    protected $group = 'DevDad'; protected $name = 'hub:init'; protected $description = 'Prepare a local encryption key and initialize an empty SQLite database from SQL.';
    public function run(array $params)
    {
        $path = ROOTPATH . '.env';
        if (!is_file($path)) {
            $env = "CI_ENVIRONMENT = production\napp.baseURL = 'http://localhost:8080/'\nencryption.key = 'hex2bin:" . bin2hex(random_bytes(32)) . "'\n";
            $file = fopen($path, 'x'); if (!$file) { CLI::error('Could not create .env.'); return; } chmod($path, 0600); fwrite($file, $env); fclose($file);
            CLI::write('Created private .env with an encryption key. Keep a secure backup; never commit it.', 'green');
        } elseif (config('Encryption')->key === '') { CLI::error('Existing .env has no encryption key. Generate one with php spark key:generate before continuing.'); return; }
        $db = db_connect();
        if ($db->DBDriver !== 'SQLite3') { CLI::write('For MySQL, import sql/mysql.sql into a NEW empty database. No schema changes made.'); return; }
        if ($db->listTables() !== []) { CLI::write('Database already contains tables. No schema changes made.'); return; }
        $sql = file_get_contents(ROOTPATH . 'sql/sqlite.sql');
        if (!$db->connID->exec($sql)) { CLI::error('SQL setup failed.'); return; }
        chmod(WRITEPATH . 'hub.sqlite', 0600);
        CLI::write('Empty SQLite database initialized from sql/sqlite.sql. Next: php spark hub:admin', 'green');
    }
}

// Colossians 3:23 - Whatever you do, work at it with all your heart.
