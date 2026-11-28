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
use CodeIgniter\Shield\Entities\User;
final class HubAdmin extends BaseCommand
{
    protected $group = 'DevDad'; protected $name = 'hub:admin'; protected $description = 'Interactively create an administrator. No password command-line arguments.';
    public function run(array $params)
    {
        $email = trim(CLI::prompt('Administrator email'));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { CLI::error('Enter a valid email address.'); return; }
        $password = CLI::prompt('Password (12+ characters)', null, 'required|min_length[12]');
        $confirm = CLI::prompt('Repeat password', null, 'required');
        if ($password !== $confirm) { CLI::error('Passwords did not match.'); return; }
        $model = auth()->getProvider();
        $user = new User(['email' => $email, 'password' => $password, 'active' => 1]);
        try {
            $db = db_connect(); $db->transException(true)->transStart();
            if (!$model->save($user)) throw new \RuntimeException('User creation failed.');
            $user = $model->findById($model->getInsertID()); $user->addGroup('admin');
            $db->transComplete(); CLI::write('Administrator created. Sign in at /login.', 'green');
        } catch (\Throwable) { if (isset($db)) $db->transRollback(); CLI::error('Administrator could not be created. Check the database and whether that email already exists.'); }
    }
}

// Colossians 3:23 - Whatever you do, work at it with all your heart.
