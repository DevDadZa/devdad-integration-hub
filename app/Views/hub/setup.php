<?php
/**
 * @package     Callcentre Management
 * @author      Alwyn C. Joubert
 * @title       IT operations manager
 * @copyright   Copyright (c) 2024
 * @license     Proprietary License
 */
?>
<?= $this->extend('hub/layout') ?><?= $this->section('main') ?>
<a class="back" href="<?= site_url('/') ?>">← All connections</a>
<div class="page-heading"><div><p class="eyebrow"><?= esc($meta['tag']) ?></p><h1><?= esc($meta['name']) ?> setup</h1><p class="subtitle"><?= esc($meta['description']) ?></p></div><span class="status <?= $values['enabled'] ? 'on' : '' ?>"><?= $values['enabled'] ? 'Enabled' : 'Disabled' ?></span></div>
<div class="setup-grid"><section class="panel"><h2>Connection settings</h2><p class="muted">Secrets are encrypted on disk. Leave a secret blank to keep its saved value.</p>
<form method="post" action="<?= site_url('integrations/' . $id) ?>" autocomplete="off"><?= csrf_field() ?>
<label class="toggle"><input type="checkbox" name="enabled" value="1" <?= $values['enabled'] ? 'checked' : '' ?>><span><strong>Enable <?= esc($meta['name']) ?></strong><small>Allow explicit actions and configured operations features.</small></span></label>
<?php foreach ($meta['fields'] as $key => [$label, $type, $default, $help]): ?><div class="field">
<?php if ($type === 'bool'): ?>
<label class="toggle"><input type="checkbox" name="<?= esc($key) ?>" value="1" <?= $values[$key] ? 'checked' : '' ?>><span><?= esc($label) ?><small><?= esc($help) ?></small></span></label>
<?php elseif ($type === 'levels'): ?>
<label><?= esc($label) ?></label><div class="check-grid"><?php foreach (['emergency','alert','critical','error','warning','notice','info','debug'] as $level): ?><label><input type="checkbox" name="<?= esc($key) ?>[]" value="<?= $level ?>" <?= in_array($level, $values[$key], true) ? 'checked' : '' ?>><?= ucfirst($level) ?></label><?php endforeach ?></div><small><?= esc($help) ?></small>
<?php else: ?>
<label for="field-<?= esc($key) ?>"><?= esc($label) ?><?= in_array($key, $meta['required'], true) ? ' *' : '' ?></label>
<?php if (in_array($type, ['numbers','phones','chatIds','userIds'], true)): ?>
<textarea id="field-<?= esc($key) ?>" name="<?= esc($key) ?>" rows="3" spellcheck="false"><?= esc(implode("\n", $values[$key])) ?></textarea>
<?php else: ?>
<input id="field-<?= esc($key) ?>" type="<?= $type === 'secret' ? 'password' : ($type === 'url' ? 'url' : 'text') ?>" name="<?= esc($key) ?>" value="<?= $type === 'secret' ? '' : esc($values[$key], 'attr') ?>" placeholder="<?= $type === 'secret' ? (!empty($savedSecrets[$key]) ? 'Saved securely · leave blank to keep' : 'Not configured') : '' ?>" maxlength="<?= $type === 'secret' ? '512' : '255' ?>" autocomplete="<?= $type === 'secret' ? 'new-password' : 'off' ?>" spellcheck="false">
<?php endif ?><small><?= esc($help) ?></small>
<?php if ($type === 'secret' && !empty($savedSecrets[$key])): ?><label class="clear-secret"><input type="checkbox" name="clear_<?= esc($key) ?>" value="1">Remove saved secret</label><?php endif ?>
<?php endif ?></div><?php endforeach ?>
<div class="form-footer"><span class="muted">Saving does not contact a provider.</span><button class="button primary">Save settings</button></div></form></section>
<aside class="setup-aside"><section class="panel"><span class="tag">SETUP GUIDE</span><h2>Before you connect</h2>
<?php if ($id === 'openai'): ?><ol><li>Create an OpenAI API project and API key.</li><li>Choose a model available to your project.</li><li>Save, enable and run a small request below. API usage may be billed.</li></ol>
<?php elseif ($id === 'wati'): ?><ol><li>Copy your API host and raw API token from WATI API Docs.</li><li>Add an approved recipient and an approved template with no dynamic parameters.</li><li>Use Send test for a real template request. WATI/provider charges may apply.</li></ol>
<?php elseif ($id === 'whatsapp'): ?><ol><li>Start the separate Node bridge from the ci4-whatsapp package.</li><li>Enter its private URL and matching API key. Approve recipients on both sides.</li><li>Enable, then open the QR page. On your phone, choose Linked Devices → Link a Device.</li></ol><p class="warning">Unofficial WhatsApp Web integration. Use a test number; compatibility changes and account restrictions are possible.</p><a class="button secondary" href="<?= site_url('admin/whatsapp') ?>">Open QR linking page ↗</a>
<?php else: ?><ol><li>Open @BotFather in Telegram and run /newbot.</li><li>Paste the bot token, add chat IDs and start a chat with your bot.</li><li>Verify the bot below. For contact enrollment, set a secret and register the HTTPS webhook.</li></ol><p>Health alerts require a scheduled <code>php spark telegram:health</code> command. Selected log forwarding starts after enabling and saving it.</p><?php endif ?>
<a class="text-link" href="https://github.com/DevDadZa/<?= esc($meta['repo']) ?>#readme" target="_blank" rel="noopener noreferrer">Full package instructions ↗</a></section>
<section class="panel"><span class="tag">EXPLICIT ACTION</span><h2>Test your connection</h2><p class="muted">Uses saved settings. No actions run automatically when this page opens.</p>
<form method="post" action="<?= site_url('integrations/' . $id . '/test') ?>"><?= csrf_field() ?>
<?php if ($id === 'openai'): ?><label for="prompt">Test prompt</label><textarea id="prompt" name="prompt" maxlength="2000" rows="3" required>Reply with a brief greeting from DevDad Integration Hub.</textarea><input type="hidden" name="mode" value="check"><p class="warning">This sends the prompt to OpenAI and may incur API charges. Do not include private data.</p>
<?php else: ?><label for="mode">Action</label><select id="mode" name="mode"><option value="check"><?= $id === 'wati' ? 'Validate saved settings (local only)' : ($id === 'telegram' ? 'Verify bot token (no message)' : 'Check private bridge status') ?></option><option value="send">Send a real test <?= $id === 'wati' ? 'template' : 'message' ?></option></select><label for="target">Approved test recipient</label><input id="target" name="target" type="text" placeholder="<?= $id === 'telegram' ? 'Telegram chat ID' : 'International digits, e.g. 27821234567' ?>" maxlength="30"><small>Needed only for Send test. Must appear in your approved list.</small><?php endif ?>
<label class="consent"><input type="checkbox" name="confirm" value="1" required>I understand this action may contact the provider or send a real message.</label><button class="button primary" <?= !$values['enabled'] ? 'disabled' : '' ?>><?= $id === 'openai' ? 'Run paid API test' : 'Run selected test' ?></button></form></section>
<?php if ($id === 'telegram'): ?><section class="panel"><h2>Contact verification webhook</h2><p class="muted">Registers this app’s public HTTPS callback with Telegram. This changes your bot’s existing webhook.</p><code class="wrap"><?= esc(site_url('webhooks/telegram')) ?></code><form method="post" action="<?= site_url('integrations/telegram/webhook') ?>"><?= csrf_field() ?><button class="button secondary" <?= !$values['enabled'] ? 'disabled' : '' ?>>Register Telegram webhook</button></form></section><?php endif ?>
</aside></div><?= $this->endSection() ?>
<?php
// Colossians 3:23 - Whatever you do, work at it with all your heart.
