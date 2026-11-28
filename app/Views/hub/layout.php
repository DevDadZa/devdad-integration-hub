<?php
/**
 * @package     Callcentre Management
 * @author      Alwyn C. Joubert
 * @title       IT operations manager
 * @copyright   Copyright (c) 2024
 * @license     Proprietary License
 */
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= esc($title ?? 'Workspace') ?> · DevDad Hub</title><link rel="stylesheet" href="<?= base_url('assets/hub.css') ?>"></head><body>
<aside class="sidebar"><a class="brand" href="<?= site_url('/') ?>"><span class="brand-icon">D.</span><span>DevDad<small>INTEGRATION HUB</small></span></a><p class="nav-label">WORKSPACE</p><a class="nav-item <?= ($active ?? '') === '' ? 'selected' : '' ?>" href="<?= site_url('/') ?>">Overview <span>↗</span></a><p class="nav-label">CONNECTIONS</p>
<?php foreach (\App\Integration\Catalog::all() as $navId => $navMeta): ?><a class="nav-item <?= ($active ?? '') === $navId ? 'selected' : '' ?>" href="<?= site_url('integrations/' . $navId) ?>"><?= esc($navMeta['name']) ?><span>→</span></a><?php endforeach ?>
<div class="sidebar-footer"><span class="avatar">A</span><div><strong>Administrator</strong><small>Shield protected</small></div><form method="post" action="<?= site_url('logout') ?>"><?= csrf_field() ?><button class="logout" aria-label="Sign out">↪</button></form></div></aside>
<div class="workspace"><header class="topbar"><span>DevDad workspace <span class="muted">/ <?= esc($title ?? '') ?></span></span><span class="shield">● &nbsp;Shield authentication</span></header><main>
<?php foreach (['message','error','result'] as $flashKey): ?><?php if (is_string(session($flashKey)) && session($flashKey) !== ''): ?><div class="notice <?= $flashKey === 'error' ? 'error' : '' ?>" role="status"><strong><?= $flashKey === 'result' ? 'Test result' : ($flashKey === 'error' ? 'Check required' : 'Saved') ?></strong><p><?= nl2br(esc(session($flashKey))) ?></p></div><?php endif ?><?php endforeach ?>
<?= $this->renderSection('main') ?><footer>Built by <a href="https://devdad.co.za" target="_blank" rel="noopener noreferrer">DevDad</a><span>CodeIgniter 4 · Shield · Your infrastructure</span></footer></main></div></body></html>
<?php

// Colossians 3:23 - Whatever you do, work at it with all your heart.
