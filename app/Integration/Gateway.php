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
final class Gateway
{
    public function __construct(private Vault $vault, private $clients = null) {}
    private function client(string $id) { return $this->clients ? ($this->clients)($id) : service($id); }
    public function enabled(string $id): array
    {
        $settings = $this->vault->values($id);
        if (!$settings['enabled']) throw new \InvalidArgumentException('Enable this integration in Setup before testing it.');
        return $settings;
    }
    public function test(string $id, string $mode, string $target = '', string $prompt = ''): string
    {
        $settings = $this->enabled($id);
        if (!in_array($mode, ['check','send'], true)) throw new \InvalidArgumentException('Choose a supported test action.');
        if ($id === 'openai') {
            if ($mode !== 'check' || trim($prompt) === '' || mb_strlen($prompt) > 2000) throw new \InvalidArgumentException('Enter a prompt of 1–2000 characters.');
            foreach ($this->vault->redactions() as $secret) if (str_contains($prompt, $secret)) throw new \InvalidArgumentException('Remove credentials from your prompt.');
            return mb_substr($this->client('openai')->generate($prompt), 0, 5000);
        }
        if ($id === 'wati' && $mode === 'check') return 'Saved WATI configuration is complete. This local check does not verify the token or contact WATI. Use Send test for a real template-message request.';
        if ($id === 'telegram' && $mode === 'check') { $bot = $this->client('telegram')->getMe(); return 'Telegram authenticated the bot' . (is_string($bot['username'] ?? null) ? ': @' . $bot['username'] : '.') ; }
        if ($id === 'whatsapp' && $mode === 'check') { $state = $this->client('whatsapp')->status(); return 'Bridge state: ' . (string) ($state['state'] ?? 'unknown') . (!empty($state['sendBlocked']) ? '. Sends blocked: investigate an earlier unknown result.' : ''); }
        $list = $id === 'telegram' ? $settings['allowedChatIds'] : ($settings['allowedNumbers'] ?? []);
        if (!in_array($target, $list, true)) throw new \InvalidArgumentException('Choose a recipient in this integration’s approved list.');
        if ($id === 'wati' && $settings['testTemplate'] === '') throw new \InvalidArgumentException('Enter an approved WATI test template without dynamic parameters first.');
        $message = 'DevDad Integration Hub: this is your administrator-requested connection test.';
        match ($id) {
            'wati' => $this->client('wati')->sendTemplate($target, $settings['testTemplate'], 'devdad-hub-test'),
            'whatsapp' => $this->client('whatsapp')->sendText($target, $message),
            'telegram' => $this->client('telegram')->sendMessage($target, $message),
            default => throw new \InvalidArgumentException('Unsupported test action.'),
        };
        return 'Test request accepted by the provider. Confirm arrival on the recipient’s device; this is not a delivery receipt.';
    }
}

// Colossians 3:23 - Whatever you do, work at it with all your heart.
