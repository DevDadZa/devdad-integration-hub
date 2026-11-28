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
<div class="page-heading"><div><p class="eyebrow">YOUR INTEGRATION WORKSPACE</p><h1>Everything, connected.</h1><p class="subtitle">Four integrations. One place to set them up and put them to work.</p></div><span class="tag">DEVDAD STARTER</span></div>
<?php $enabled = count(array_filter($cards, static fn ($card) => $card['enabled'])); ?>
<div class="stats"><div><span class="muted">Available integrations</span><strong>04 <small>Ready to configure</small></strong></div><div><span class="muted">Enabled in this app</span><strong><?= sprintf('%02d', $enabled) ?> <small>Configuration status</small></strong></div><div><span class="muted">Access control</span><strong class="text-stat">Shield <small>Administrator only</small></strong></div></div>
<div class="section-heading"><h2>Your connections</h2><span class="muted">Configure first. Test when you’re ready.</span></div><div class="cards">
<?php foreach ($cards as $id => $card): ?><article class="card provider-<?= esc($id) ?>"><div class="card-top"><span class="provider-icon"><?= ['openai'=>'AI','wati'=>'W','whatsapp'=>'WA','telegram'=>'TG'][$id] ?></span><span class="status <?= $card['enabled'] ? 'on' : '' ?>"><?= $card['enabled'] ? 'Enabled' : 'Disabled' ?></span></div><p class="eyebrow"><?= esc($card['tag']) ?></p><h2><?= esc($card['name']) ?></h2><p><?= esc($card['description']) ?></p><div class="card-bottom"><span class="muted"><?= $card['configured'] ? 'Credentials saved' : 'Setup needed' ?></span><a class="text-link" href="<?= site_url('integrations/' . $id) ?>">Open setup ↗</a></div></article><?php endforeach ?></div>
<div class="bottom-grid"><section class="panel"><div class="section-heading"><h2>Recent activity</h2><span class="tag">AUDIT LOG</span></div><p class="muted">Configuration changes and requested tests. Message content and credentials are excluded.</p><?php if ($audit === []): ?><div class="empty"><span>↗</span><strong>Your workspace starts here</strong><p>Set up your first connection to see activity.</p></div><?php else: ?><table><thead><tr><th>Connection</th><th>Action</th><th>Result</th><th>Time (UTC)</th></tr></thead><tbody><?php foreach ($audit as $event): ?><tr><td><?= esc(ucfirst($event['integration'])) ?></td><td><?= esc($event['action']) ?></td><td><?= esc($event['status']) ?></td><td><?= esc($event['created_at']) ?></td></tr><?php endforeach ?></tbody></table><?php endif ?></section><section class="panel getting-started"><span class="tag">GETTING STARTED</span><h2>Make your first connection.</h2><ol><li><strong>Add your credentials</strong><span>Only administrators can manage setup.</span></li><li><strong>Enable the integration</strong><span>Nothing is sent when settings are saved.</span></li><li><strong>Run an explicit test</strong><span>Confirm the result with your provider.</span></li></ol><p class="muted">“Enabled” describes saved configuration, not live provider availability.</p></section></div>
<?= $this->endSection() ?>
<?php

// Colossians 3:23 - Whatever you do, work at it with all your heart.
