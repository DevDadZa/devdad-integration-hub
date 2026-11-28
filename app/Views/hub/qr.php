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
<a class="back" href="<?= site_url('integrations/whatsapp') ?>">← WhatsApp setup</a>
<div class="page-heading"><div><p class="eyebrow">LINKED DEVICE</p><h1>Link your WhatsApp.</h1><p class="subtitle">Scan the QR using the account you want this bridge to access.</p></div><span class="status <?= $status === 'connected' ? 'on' : '' ?>"><?= esc($status) ?></span></div>
<div class="setup-grid"><section class="panel">
<?php if (is_string(session('whatsappNotice'))): ?><div class="notice" role="status"><?= esc(session('whatsappNotice')) ?></div><?php endif ?>
<?php if ($error): ?><div class="notice error"><?= esc($error) ?></div><?php endif ?>
<?php if ($qr): ?><img style="width:320px;max-width:100%;height:auto;image-rendering:pixelated" src="<?= esc($qr, 'attr') ?>" alt="WhatsApp device-linking QR code"><p>On your phone: WhatsApp → Settings (or ⋮) → Linked Devices → Link a Device.</p>
<?php elseif ($status === 'connected'): ?><h2>Your account is connected.</h2><p>Return to Setup to send a test to an approved recipient.</p>
<?php else: ?><h2>Ready when you are.</h2><p>Start linking, then refresh this page until the QR appears.</p><?php endif ?>
<a class="button secondary" href="<?= site_url('admin/whatsapp') ?>">Refresh status / QR</a>
<form method="post" action="<?= site_url('admin/whatsapp/connect') ?>"><?= csrf_field() ?><button class="button primary" <?= $status === 'disabled' ? 'disabled' : '' ?>>Start linking</button></form>
<form method="post" action="<?= site_url('admin/whatsapp/logout') ?>"><?= csrf_field() ?><button class="button secondary" <?= $status === 'disabled' ? 'disabled' : '' ?>>Disconnect account</button></form>
</section><section class="panel"><span class="tag">KEEP THIS PRIVATE</span><h2>A QR grants account access.</h2><p>Only scan this QR with a test account you control. Do not share real QR screenshots. The bridge stores the linked-device session privately.</p><p>QR codes expire. A short reconnect after scanning is expected; refresh until the status becomes connected.</p><p>To revoke access, disconnect here and verify the device is removed from Linked Devices on your phone.</p><p class="warning">This is an unofficial WhatsApp Web connection. Account restrictions and breaking protocol changes are possible.</p></section></div>
<?= $this->endSection() ?>
<?php
// Colossians 3:23 - Whatever you do, work at it with all your heart.
