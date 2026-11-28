<?php
/**
 * @package     Callcentre Management
 * @author      Alwyn C. Joubert
 * @title       IT operations manager
 * @copyright   Copyright (c) 2024
 * @license     Proprietary License
 */
declare(strict_types=1);
namespace App\Controllers;
use App\Integration\Catalog;
use CodeIgniter\Exceptions\PageNotFoundException;
final class Hub extends BaseController
{
    private function meta(string $id): array
    { try { return Catalog::get($id); } catch (\InvalidArgumentException) { throw PageNotFoundException::forPageNotFound(); } }
    public function index()
    {
        $cards = [];
        foreach (Catalog::all() as $id => $meta) { $values = service('integrationVault')->values($id); $cards[$id] = $meta + ['enabled' => $values['enabled'], 'configured' => count(array_filter($meta['required'], static fn ($key) => $values[$key] === '')) === 0]; }
        $audit = db_connect()->table('hub_audit')->orderBy('id', 'DESC')->limit(10)->get()->getResultArray();
        return view('hub/dashboard', ['title' => 'Overview', 'active' => '', 'cards' => $cards, 'audit' => $audit]);
    }
    public function setup(string $id)
    {
        $meta = $this->meta($id); $values = service('integrationVault')->values($id); $savedSecrets = [];
        foreach ($meta['fields'] as $key => $field) if ($field[1] === 'secret') { $savedSecrets[$key] = $values[$key] !== ''; $values[$key] = ''; }
        return view('hub/setup', ['title' => $meta['name'] . ' setup', 'active' => $id, 'id' => $id, 'meta' => $meta, 'values' => $values, 'savedSecrets' => $savedSecrets]);
    }
    public function save(string $id)
    {
        $this->meta($id);
        try { service('integrationVault')->update($id, $this->request->getPost()); $this->audit($id, 'settings', 'saved'); $message = 'Settings saved. No provider request was made.'; }
        catch (\InvalidArgumentException $e) { return $this->back($id, 'error', $e->getMessage()); }
        catch (\Throwable) { return $this->back($id, 'error', 'Settings could not be saved. Check the encryption key and writable directory.'); }
        return $this->back($id, 'message', $message);
    }
    public function test(string $id)
    {
        $this->meta($id);
        if (($this->request->getPost('confirm') ?? '') !== '1') return $this->back($id, 'error', 'Confirm the provider action before running it.');
        $key = 'provider-action-' . auth()->id();
        if (!service('throttler')->check($key, 5, 60)) return $this->back($id, 'error', 'Please wait before running another provider action.');
        try {
            $result = service('integrationGateway')->test($id, (string) $this->request->getPost('mode'), (string) $this->request->getPost('target'), (string) $this->request->getPost('prompt'));
            $this->audit($id, 'test', 'accepted');
            return $this->back($id, 'result', $result);
        } catch (\InvalidArgumentException $e) { $message = $e->getMessage(); }
        catch (\Throwable) { $message = 'Provider request failed or its outcome is unknown. Check configuration and the provider before retrying; no automatic retry was made.'; }
        $this->audit($id, 'test', 'failed'); return $this->back($id, 'error', $message);
    }
    public function qr()
    {
        $status = 'disabled'; $qr = null; $error = null;
        try {
            service('integrationGateway')->enabled('whatsapp');
            $status = (string) (service('whatsapp')->status()['state'] ?? 'unknown');
            if ($status === 'qr') $qr = service('whatsapp')->qr()['dataUrl'] ?? null;
        } catch (\Throwable) { $error = 'Enable WhatsApp in Setup and start the bridge. If the QR expired, refresh shortly.'; }
        if (!is_string($qr) || !preg_match('#^data:image/png;base64,[A-Za-z0-9+/=]+$#D', $qr)) $qr = null;
        return view('hub/qr', ['title'=>'Link WhatsApp', 'active'=>'whatsapp', 'status'=>$status, 'qr'=>$qr, 'error'=>$error]);
    }
    public function connectWhatsApp()
    {
        try { service('integrationGateway')->enabled('whatsapp'); service('whatsapp')->connect(); $message = 'Linking started. Refresh the QR page if needed.'; }
        catch (\Throwable) { $message = 'Could not start linking. Enable WhatsApp and check your private bridge.'; }
        $this->audit('whatsapp', 'link', 'requested');
        return redirect()->to(site_url('admin/whatsapp'), 303)->with('whatsappNotice', $message);
    }
    public function disconnectWhatsApp()
    {
        try { service('integrationGateway')->enabled('whatsapp'); service('whatsapp')->logout(); $message = 'Disconnected. Check Linked Devices on your phone.'; }
        catch (\Throwable) { $message = 'Unlink could not be confirmed. Check Linked Devices on your phone.'; }
        $this->audit('whatsapp', 'unlink', 'requested');
        return redirect()->to(site_url('admin/whatsapp'), 303)->with('whatsappNotice', $message);
    }
    public function registerTelegramWebhook()
    {
        try {
            service('integrationGateway')->enabled('telegram');
            $url = site_url('webhooks/telegram');
            if (!str_starts_with($url, 'https://')) throw new \InvalidArgumentException('Set the application base URL to public HTTPS before registering a webhook.');
            service('telegram')->setWebhook($url); $this->audit('telegram', 'webhook', 'registered');
            return $this->back('telegram', 'message', 'Telegram webhook registered for this application’s HTTPS URL.');
        } catch (\InvalidArgumentException $e) { return $this->back('telegram', 'error', $e->getMessage()); }
        catch (\Throwable) { return $this->back('telegram', 'error', 'Webhook registration failed. Check the bot token, secret and public HTTPS URL.'); }
    }
    public function logout() { auth()->logout(); return redirect()->to(site_url('login'), 303); }
    private function back(string $id, string $key, string $value) { return redirect()->to(site_url('integrations/' . $id), 303)->with($key, $value); }
    private function audit(string $id, string $action, string $status): void
    { db_connect()->table('hub_audit')->insert(['user_id' => auth()->id(), 'integration' => $id, 'action' => $action, 'status' => $status, 'created_at' => date('Y-m-d H:i:s')]); }
}

// Colossians 3:23 - Whatever you do, work at it with all your heart.
