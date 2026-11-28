<?php
/**
 * @package     Callcentre Management
 * @author      Alwyn C. Joubert
 * @title       IT operations manager
 * @copyright   Copyright (c) 2024
 * @license     Proprietary License
 */
declare(strict_types=1);
use CodeIgniter\Test\{CIUnitTestCase, FeatureTestTrait};
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Shield\Entities\User;
use App\Integration\Vault;

final class AccessTest extends CIUnitTestCase
{
    use FeatureTestTrait;
    use AuthenticationTesting;
    private string $directory;
    private Vault $vault;
    protected function setUp(): void
    {
        parent::setUp();
        $db = db_connect();
        self::assertSame(':memory:', $db->database, 'Tests must never touch the application database.');
        $db->initialize();
        if (!$db->tableExists('users')) self::assertTrue($db->connID->exec(file_get_contents(ROOTPATH . 'sql/sqlite.sql')));
        foreach (['auth_identities','auth_groups_users','auth_permissions_users','auth_remember_tokens','auth_logins','auth_token_logins','users','settings','hub_audit'] as $table) $db->table($table)->emptyTable();
        $this->directory = sys_get_temp_dir() . '/devdad-hub-access-' . bin2hex(random_bytes(8)); mkdir($this->directory, 0700);
        $config = new \Config\Encryption(); $config->key = str_repeat('T', 32);
        $cipher = (new \CodeIgniter\Encryption\Encryption($config))->initialize($config);
        $this->vault = new Vault($this->directory . '/vault', $cipher);
        \Config\Services::injectMock('integrationVault', $this->vault);
        service('cache')->clean();
    }
    protected function tearDown(): void
    {
        foreach (glob($this->directory . '/*') as $file) if (is_file($file) && realpath(dirname($file)) === realpath($this->directory)) unlink($file);
        rmdir($this->directory); parent::tearDown();
    }
    private function user(string $group): User
    {
        $provider = auth()->getProvider(); $user = new User(['email'=>$group.'@example.test','password'=>'Offline-Test-Password-2026!','active'=>1]);
        self::assertTrue($provider->save($user)); $user = $provider->findById($provider->getInsertID()); $user->addGroup($group); return $user;
    }
    public function testLoginUsesShieldAndPublicRegistrationIsDisabled(): void
    {
        self::assertFalse(config('Auth')->allowRegistration); self::assertSame('session', config('Security')->csrfProtection);
        $result = $this->get('login'); $result->assertOK(); $result->assertSee('CodeIgniter Shield'); $result->assertSee('Email address');
        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class); $this->get('register');
    }
    public function testAnonymousCannotViewDashboardOrCredentials(): void
    {
        $this->get('/')->assertRedirect(); $this->get('integrations/openai')->assertRedirect(); $this->get('admin/whatsapp')->assertRedirect();
    }
    public function testSignedInOrdinaryUserCannotAccessAdministratorRoutes(): void
    { $this->actingAs($this->user('user'))->withSession()->get('integrations/telegram')->assertStatus(403); }
    public function testAdministratorCanSeeFourIntegrations(): void
    {
        $this->actingAs($this->user('admin'))->withSession();
        $result = $this->get('/'); $result->assertOK(); foreach (['Everything, connected.','OpenAI','WATI','Telegram','WhatsApp QR'] as $text) $result->assertSee($text);
    }
    public function testSavedSecretsNeverAppearInSettingsHtml(): void
    {
        $secret = 'private-test-secret-never-render'; $this->vault->update('openai', ['apiKey'=>$secret,'model'=>'test']);
        $this->actingAs($this->user('admin'))->withSession();
        $result = $this->get('integrations/openai'); $result->assertOK(); $result->assertSee('Saved securely'); self::assertStringNotContainsString($secret, $result->getBody());
        self::assertStringContainsString('no-store', $result->response()->getHeaderLine('Cache-Control'));
    }
    public function testDisabledCallbacksRejectRequestsWithoutProviderCalls(): void
    { $this->post('webhooks/telegram', [])->assertStatus(400); $this->post('webhooks/whatsapp', [])->assertStatus(400); }
    public function testUnknownIntegrationIsNotASettingsBackdoor(): void
    { $this->actingAs($this->user('admin'))->withSession(); $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class); $this->get('integrations/arbitrary'); }
    public function testSdkServicesResolveToInstalledPackages(): void
    {
        self::assertInstanceOf(\DevDad\OpenAI\Client::class, service('openai'));
        self::assertInstanceOf(\DevDad\Wati\Client::class, service('wati'));
        self::assertInstanceOf(\DevDad\Telegram\Client::class, service('telegram'));
        self::assertInstanceOf(\DevDad\WhatsApp\Client::class, service('whatsapp'));
    }
}
// Colossians 3:23 - Whatever you do, work at it with all your heart.
