<?php
/**
 * @package     Callcentre Management
 * @author      Alwyn C. Joubert
 * @title       IT operations manager
 * @copyright   Copyright (c) 2024
 * @license     Proprietary License
 */
declare(strict_types=1);
namespace App\Integration;
/** All provider settings are authenticated-encrypted; no plaintext secret fields are stored. */
final class Vault
{
    public function __construct(private string $path, private $cipher) {}
    private function cipher() { return is_callable($this->cipher) ? ($this->cipher)() : $this->cipher; }
    public function values(string $id): array
    { return array_replace(Catalog::defaults($id), $this->read()[$id] ?? []); }
    private function read(): array
    {
        if (!is_file($this->path)) return [];
        $encrypted = file_get_contents($this->path);
        if ($encrypted === false || strlen($encrypted) > 131072) throw new \RuntimeException('Settings vault cannot be read.');
        try {
            $decoded = json_decode($this->cipher()->decrypt($encrypted), true, 16, JSON_THROW_ON_ERROR);
            if (!is_array($decoded)) throw new \RuntimeException();
            return $decoded;
        } catch (\Throwable) { throw new \RuntimeException('Settings vault is locked or damaged. Check the encryption key and restore a backup.'); }
    }
    public function update(string $id, array $input): void
    {
        $dir = dirname($this->path);
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) throw new \RuntimeException('Settings directory is not writable.');
        $lock = fopen($this->path . '.lock', 'c+');
        if (!$lock || !flock($lock, LOCK_EX)) throw new \RuntimeException('Settings vault is busy.');
        try {
            $all = $this->read(); $values = Catalog::normalize($id, $input, array_replace(Catalog::defaults($id), $all[$id] ?? []));
            $all[$id] = $values;
            $encrypted = $this->cipher()->encrypt(json_encode($all, JSON_THROW_ON_ERROR));
            $temp = tempnam($dir, 'vault-'); if ($temp === false) throw new \RuntimeException('Could not save settings.');
            try {
                chmod($temp, 0600);
                if (file_put_contents($temp, $encrypted, LOCK_EX) !== strlen($encrypted) || !rename($temp, $this->path)) throw new \RuntimeException('Could not save settings.');
            } finally { if (is_file($temp)) unlink($temp); }
            chmod($this->path, 0600); chmod($this->path . '.lock', 0600);
        } finally { flock($lock, LOCK_UN); fclose($lock); }
    }
    public function redactions(): array
    {
        $secrets = [];
        foreach (Catalog::all() as $id => $meta) foreach ($meta['fields'] as $field => $spec) if ($spec[1] === 'secret') { $value = $this->values($id)[$field]; if ($value !== '') $secrets[] = $value; }
        return $secrets;
    }
}

// Colossians 3:23 - Whatever you do, work at it with all your heart.
