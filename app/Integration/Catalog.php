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
final class Catalog
{
    public static function all(): array
    {
        return [
            'openai' => ['name' => 'OpenAI', 'tag' => 'AI WORKSPACE', 'description' => 'Generate text and summaries through the Responses API.', 'repo' => 'ci4-openai', 'fields' => [
                'apiKey' => ['API key', 'secret', '', 'Create a project key in your OpenAI account. Never paste it into prompts.'],
                'model' => ['Model', 'text', 'gpt-4.1-mini', 'Use a model available to your API project.'],
            ], 'required' => ['apiKey', 'model']],
            'wati' => ['name' => 'WATI', 'tag' => 'BUSINESS MESSAGING', 'description' => 'Send messages through your WATI business account.', 'repo' => 'ci4-wati', 'fields' => [
                'apiHost' => ['API host', 'url', 'https://live-mt-server.wati.io', 'WATI HTTPS host only; no tenant ID or API path.'],
                'apiToken' => ['API token', 'secret', '', 'Raw token from WATI API Docs. Leave out the Bearer prefix.'],
                'testTemplate' => ['Approved test template', 'text', '', 'Exact WATI template name with no dynamic parameters. Used only by Send test.'],
                'channel' => ['Channel', 'text', '', 'The channel identifier required by your WATI account.'],
                'allowedNumbers' => ['Approved test recipients', 'numbers', [], 'International digits, comma or newline separated.'],
            ], 'required' => ['apiHost', 'apiToken']],
            'whatsapp' => ['name' => 'WhatsApp QR', 'tag' => 'LINKED DEVICE', 'description' => 'Link a test account using a private Node.js bridge.', 'repo' => 'ci4-whatsapp', 'fields' => [
                'bridgeUrl' => ['Bridge URL', 'url', 'http://127.0.0.1:8787', 'Start the bridge separately. Keep its API private.'],
                'apiKey' => ['Bridge API key', 'secret', '', 'Must match BRIDGE_API_KEY on the bridge.'],
                'allowedNumbers' => ['Approved recipients', 'numbers', [], 'Must also appear in the bridge ALLOWED_NUMBERS setting.'],
                'webhookSecret' => ['Incoming webhook secret', 'secret', '', 'Optional independent secret matching the bridge WEBHOOK_SECRET.'],
            ], 'required' => ['bridgeUrl', 'apiKey']],
            'telegram' => ['name' => 'Telegram', 'tag' => 'BOTS & OPERATIONS', 'description' => 'Connect a bot, approve recipients and configure operations alerts.', 'repo' => 'ci4-telegram', 'fields' => [
                'botToken' => ['BotFather token', 'secret', '', 'Create a bot with @BotFather using /newbot.'],
                'allowedChatIds' => ['Approved chat IDs', 'chatIds', [], 'Numeric IDs; negative IDs may identify groups.'],
                'alertChatIds' => ['Operations alert chat IDs', 'chatIds', [], 'Must also be in your approved chat IDs.'],
                'webhookSecret' => ['Webhook secret', 'secret', '', 'Generate 32+ random letters/digits. Required for contact verification.'],
                'enrollmentEnabled' => ['Allow contact verification', 'bool', false, 'Users must share their own Telegram contact from a private chat.'],
                'allowedPhoneNumbers' => ['Approved phone numbers', 'phones', [], 'International numbers beginning with +. Ownership is checked by the bot.'],
                'allowedUserIds' => ['Approved user IDs', 'userIds', [], 'Optional extra restriction for contact verification.'],
                'healthAlertsEnabled' => ['Send health alerts', 'bool', false, 'Requires scheduling telegram:health. Saving this does not add a scheduler.'],
                'healthDatabaseCheck' => ['Check the database', 'bool', false, 'Include the application database in scheduled health checks.'],
                'logForwardingEnabled' => ['Forward selected log levels', 'bool', false, 'Sends operational log content to approved alert chats. Review sensitive-data handling first.'],
                'logLevels' => ['Log levels', 'levels', ['emergency','alert','critical','error'], 'Select exactly which levels may be forwarded.'],
            ], 'required' => ['botToken']],
        ];
    }
    public static function get(string $id): array
    { return self::all()[$id] ?? throw new \InvalidArgumentException('Unknown integration.'); }
    public static function defaults(string $id): array
    { return ['enabled' => false] + array_map(static fn ($field) => $field[2], self::get($id)['fields']); }
    public static function normalize(string $id, array $input, array $old): array
    {
        $meta = self::get($id); $values = self::defaults($id); $values['enabled'] = ($input['enabled'] ?? '') === '1';
        foreach ($meta['fields'] as $key => [$label, $type]) {
            $raw = $input[$key] ?? '';
            if ($type === 'bool') { $values[$key] = $raw === '1'; continue; }
            if ($type === 'levels') {
                $levels = is_array($raw) ? $raw : [];
                if (count(array_filter($levels, 'is_string')) !== count($levels)) throw new \InvalidArgumentException('Choose valid log levels.');
                if (array_diff($levels, ['emergency','alert','critical','error','warning','notice','info','debug'])) throw new \InvalidArgumentException('Choose valid log levels.');
                $values[$key] = array_values(array_unique($levels)); continue;
            }
            if (!is_string($raw) || strlen($raw) > 4096) throw new \InvalidArgumentException($label . ' is invalid or too long.');
            $raw = trim($raw);
            if ($type === 'secret') {
                if (($input['clear_' . $key] ?? '') === '1') $raw = '';
                elseif ($raw === '') $raw = $old[$key] ?? '';
                if (preg_match('/\s/', $raw) || strlen($raw) > 512) throw new \InvalidArgumentException($label . ' must be a raw secret without whitespace.');
                $values[$key] = $raw; continue;
            }
            if (in_array($type, ['numbers','chatIds','phones','userIds'], true)) {
                $items = preg_split('/[\s,]+/', $raw, -1, PREG_SPLIT_NO_EMPTY);
                $pattern = match ($type) { 'numbers' => '/^[1-9][0-9]{7,14}$/D', 'phones' => '/^\+[1-9][0-9]{7,14}$/D', 'chatIds' => '/^-?[1-9][0-9]{0,18}$/D', default => '/^[1-9][0-9]{0,18}$/D' };
                if (count($items) > 100) throw new \InvalidArgumentException('Use at most 100 approved recipients.');
                foreach ($items as $item) if (!preg_match($pattern, $item)) throw new \InvalidArgumentException($label . ' contains an invalid value.');
                $values[$key] = array_values(array_unique($items)); continue;
            }
            if (preg_match('/[\x00-\x1F]/', $raw) || strlen($raw) > 255) throw new \InvalidArgumentException($label . ' is invalid.');
            $values[$key] = $raw;
        }
        if ($id === 'wati') {
            $url = parse_url($values['apiHost']); $host = strtolower($url['host'] ?? '');
            if (($url['scheme'] ?? '') !== 'https' || !str_ends_with($host, '.wati.io') || isset($url['user']) || isset($url['port']) || isset($url['query']) || isset($url['fragment']) || !in_array($url['path'] ?? '', ['', '/'], true)) throw new \InvalidArgumentException('Use a WATI HTTPS host ending in .wati.io without a path or port.');
        }
        if ($id === 'whatsapp') {
            $url = parse_url($values['bridgeUrl']);
            if (!in_array($url['scheme'] ?? '', ['http','https'], true) || (($url['scheme'] ?? '') === 'http' && !in_array(strtolower($url['host'] ?? ''), ['127.0.0.1','localhost','[::1]'], true)) || empty($url['host']) || isset($url['user']) || isset($url['query']) || isset($url['fragment']) || !in_array($url['path'] ?? '', ['', '/'], true)) throw new \InvalidArgumentException('Bridge must use loopback HTTP or private HTTPS, with no path or query.');
            foreach (['apiKey','webhookSecret'] as $key) if ($values[$key] !== '' && !preg_match('/^[A-Za-z0-9_-]{32,256}$/D', $values[$key])) throw new \InvalidArgumentException('Bridge secrets must contain 32–256 letters, digits, underscores or hyphens.');
            if ($values['webhookSecret'] !== '' && $values['webhookSecret'] === $values['apiKey']) throw new \InvalidArgumentException('Use independent API and webhook secrets.');
        }
        if ($id === 'telegram') {
            if ($values['botToken'] !== '' && !preg_match('/^[0-9]+:[A-Za-z0-9_-]+$/D', $values['botToken'])) throw new \InvalidArgumentException('Use the raw BotFather token.');
            if ($values['webhookSecret'] !== '' && !preg_match('/^[A-Za-z0-9_-]{32,256}$/D', $values['webhookSecret'])) throw new \InvalidArgumentException('Webhook secret must contain 32–256 letters, digits, underscores or hyphens.');
            if (array_diff($values['alertChatIds'], $values['allowedChatIds'])) throw new \InvalidArgumentException('Alert chat IDs must also be approved chat IDs.');
            if ($values['enrollmentEnabled'] && $values['webhookSecret'] === '') throw new \InvalidArgumentException('Contact verification needs a webhook secret.');
        }
        if ($values['enabled']) foreach ($meta['required'] as $key) if ($values[$key] === '') throw new \InvalidArgumentException('Complete the required credentials before enabling this integration.');
        return $values;
    }
}

// Colossians 3:23 - Whatever you do, work at it with all your heart.
