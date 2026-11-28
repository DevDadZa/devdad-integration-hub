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
final class Incoming extends BaseController
{
    public function telegram()
    {
        try {
            service('integrationGateway')->enabled('telegram');
            service('telegramWebhook')->handle($this->request->getBody(), $this->request->getHeaderLine('X-Telegram-Bot-Api-Secret-Token'));
            return $this->response->setJSON(['ok' => true]);
        } catch (\Throwable) { return $this->response->setStatusCode(400)->setJSON(['ok' => false]); }
    }
    public function whatsapp()
    {
        try {
            service('integrationGateway')->enabled('whatsapp');
            service('whatsappWebhook')->verify($this->request->getBody(), $this->request->getHeaderLine('X-WhatsApp-Timestamp'), $this->request->getHeaderLine('X-WhatsApp-Signature'));
            // Signature verification demo only. No message bodies or side effects are stored.
            return $this->response->setJSON(['ok' => true, 'handled' => false]);
        } catch (\Throwable) { return $this->response->setStatusCode(400)->setJSON(['ok' => false]); }
    }
}

// Colossians 3:23 - Whatever you do, work at it with all your heart.
