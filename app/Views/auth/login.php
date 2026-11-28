<?php
/**
 * @package     Callcentre Management
 * @author      Alwyn C. Joubert
 * @title       IT operations manager
 * @copyright   Copyright (c) 2024
 * @license     Proprietary License
 */
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sign in · DevDad Hub</title><link rel="stylesheet" href="<?= base_url('assets/hub.css') ?>"></head><body class="login-page"><main class="login-card"><a class="brand" href="<?= site_url('login') ?>"><span class="brand-icon">D.</span><span>DevDad<small>INTEGRATION HUB</small></span></a><p class="eyebrow">WELCOME TO YOUR WORKSPACE</p><h1>Good to have you here.</h1><p class="subtitle">Sign in to manage your connections.</p><?php if (session('error') || session('errors')): ?><div class="notice error" role="alert">Sign-in failed. Check your details and try again.</div><?php endif ?><form method="post" action="<?= url_to('login') ?>"><?= csrf_field() ?><label for="email">Email address</label><input id="email" name="email" type="email" autocomplete="username" required maxlength="254"><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" required><button class="button primary">Sign in →</button></form><p class="muted login-note">Protected by CodeIgniter Shield. Accounts are created by an administrator; public registration is disabled.</p></main></body></html>
<?php

// Colossians 3:23 - Whatever you do, work at it with all your heart.
