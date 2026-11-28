<?php
/**
 * @package     Callcentre Management
 * @author      Alwyn C. Joubert
 * @title       IT operations manager
 * @copyright   Copyright (c) 2024
 * @license     Proprietary License
 */
declare(strict_types=1);
use App\Integration\{Catalog, Vault, Gateway};
use CodeIgniter\Test\CIUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class IntegrationTest extends CIUnitTestCase
{
    private string $directory;
    private Vault $vault;
    protected function setUp(): void
    {
        parent::setUp();
        $this->directory = sys_get_temp_dir() . '/devdad-hub-test-' . bin2hex(random_bytes(8));
        mkdir($this->directory, 0700);
        $config = new \Config\Encryption(); $config->key = str_repeat('K', 32);
        $cipher = (new \CodeIgniter\Encryption\Encryption($config))->initialize($config);
        $this->vault = new Vault($this->directory . '/vault', $cipher);
    }
    protected function tearDown(): void
    {
        foreach (glob($this->directory . '/*') as $file) { if (is_file($file) && realpath(dirname($file)) === realpath($this->directory)) unlink($file); }
        rmdir($this->directory); parent::tearDown();
    }
    public function testAllFourDefaultToDisabled(): void
    {
        self::assertSame(['openai','wati','whatsapp','telegram'], array_keys(Catalog::all()));
        foreach (Catalog::all() as $id => $meta) self::assertFalse($this->vault->values($id)['enabled']);
    }
    public function testSecretsAreEncryptedPreservedAndExplicitlyClearable(): void
    {
        $secret = 'test-private-key-' . str_repeat('a', 25);
        $this->vault->update('openai', ['apiKey' => $secret, 'model' => 'gpt-4.1-mini', 'enabled' => '1']);
        self::assertStringNotContainsString($secret, file_get_contents($this->directory . '/vault'));
        self::assertSame($secret, $this->vault->values('openai')['apiKey']);
        $this->vault->update('openai', ['apiKey' => '', 'model' => 'another-model']);
        self::assertSame($secret, $this->vault->values('openai')['apiKey']);
        self::assertFalse($this->vault->values('openai')['enabled']);
        $this->vault->update('openai', ['clear_apiKey' => '1', 'model' => 'another-model']);
        self::assertSame('', $this->vault->values('openai')['apiKey']);
    }
    public function testCiphertextTamperingFailsClosedWithoutSecretDetails(): void
    {
        $this->vault->update('openai', ['apiKey' => 'private-test-key', 'model' => 'test']);
        file_put_contents($this->directory . '/vault', 'tampered');
        $this->expectException(RuntimeException::class); $this->expectExceptionMessage('locked or damaged'); $this->vault->values('openai');
    }
    public function testFailedUpdateKeepsPreviousEncryptedSettings(): void
    {
        $this->vault->update('openai', ['apiKey' => 'test-key', 'model' => 'test']);
        $before = file_get_contents($this->directory . '/vault');
        try { $this->vault->update('openai', ['clear_apiKey' => '1', 'enabled' => '1', 'model' => 'test']); self::fail('Must reject'); } catch (InvalidArgumentException) {}
        self::assertSame($before, file_get_contents($this->directory . '/vault'));
    }
    public static function badSettings(): array
    {
        return [
            ['openai', ['enabled'=>'1','model'=>'test']],
            ['wati', ['apiHost'=>'http://live-mt-server.wati.io']],
            ['wati', ['apiHost'=>'https://wati.io.evil.example']],
            ['wati', ['apiHost'=>'https://live-mt-server.wati.io/tenant']],
            ['whatsapp', ['bridgeUrl'=>'http://remote.example']],
            ['whatsapp', ['bridgeUrl'=>'http://127.0.0.1/path']],
            ['whatsapp', ['bridgeUrl'=>'http://127.0.0.1:8787', 'apiKey'=>'short']],
            ['telegram', ['botToken'=>'Bearer invalid']],
            ['telegram', ['allowedChatIds'=>'123', 'alertChatIds'=>'456']],
            ['telegram', ['enrollmentEnabled'=>'1']],
            ['telegram', ['allowedPhoneNumbers'=>'0821234567']],
            ['telegram', ['allowedUserIds'=>'-123']],
            ['telegram', ['logLevels'=>['invented']]],
            ['telegram', ['logLevels'=>[['nested']]]],
            ['whatsapp', ['bridgeUrl'=>'http://127.0.0.1:8787','allowedNumbers'=>'+27821234567']],
        ];
    }
    #[DataProvider('badSettings')]
    public function testInvalidSettingsAreRejected(string $id, array $input): void
    { $this->expectException(InvalidArgumentException::class); Catalog::normalize($id, $input, Catalog::defaults($id)); }
    public function testListsPreserveStringIdsAndDeduplicate(): void
    {
        $values = Catalog::normalize('telegram', ['allowedChatIds'=>"123,-100123\n123", 'alertChatIds'=>'123', 'allowedPhoneNumbers'=>'+27821234567', 'logLevels'=>['error','error']], Catalog::defaults('telegram'));
        self::assertSame(['123','-100123'], $values['allowedChatIds']); self::assertSame(['error'], $values['logLevels']);
    }
    public function testDisabledGatewayNeverConstructsAnExternalClient(): void
    {
        $gateway = new Gateway($this->vault, static fn () => throw new RuntimeException('Network should not run'));
        $this->expectException(InvalidArgumentException::class); $gateway->test('openai','check','','hello');
    }
    public function testWatiLocalCheckDoesNotAuthenticateOrSend(): void
    {
        $this->vault->update('wati', ['apiHost'=>'https://live-mt-server.wati.io','apiToken'=>'test-token','enabled'=>'1']);
        $gateway = new Gateway($this->vault, static fn () => throw new RuntimeException('No network expected'));
        self::assertStringContainsString('does not verify', $gateway->test('wati','check'));
    }
    public function testApprovedSendUsesTheActualPluginMethodAndDoesNotRetry(): void
    {
        $this->vault->update('wati', ['apiHost'=>'https://live-mt-server.wati.io','apiToken'=>'test-token','allowedNumbers'=>'27821234567','testTemplate'=>'hello_test','enabled'=>'1']);
        $client = new class { public array $calls=[]; public function sendTemplate(...$args) { $this->calls[]=$args; return []; } };
        $gateway = new Gateway($this->vault, static fn () => $client);
        self::assertStringContainsString('accepted', $gateway->test('wati','send','27821234567'));
        self::assertSame([['27821234567','hello_test','devdad-hub-test']], $client->calls);
        try { $gateway->test('wati','send','27829999999'); self::fail('Must reject'); } catch (InvalidArgumentException) {}
        self::assertCount(1, $client->calls);
    }
    public function testOpenAiRejectsAConfiguredSecretInsideThePrompt(): void
    {
        $this->vault->update('openai', ['apiKey'=>'private-token-value','model'=>'test','enabled'=>'1']);
        $gateway = new Gateway($this->vault, static fn () => throw new RuntimeException('No network expected'));
        $this->expectException(InvalidArgumentException::class); $gateway->test('openai','check','','Here is private-token-value');
    }
    public function testOpenAiUsesTheRealGenerateMethodWithTheEnteredPrompt(): void
    {
        $this->vault->update('openai', ['apiKey'=>'offline-test-key','model'=>'test','enabled'=>'1']);
        $client = new class { public array $calls=[]; public function generate($prompt) { $this->calls[]=$prompt; return 'Offline generated result'; } };
        $gateway = new Gateway($this->vault, static fn () => $client);
        self::assertSame('Offline generated result', $gateway->test('openai','check','','Hello'));
        self::assertSame(['Hello'], $client->calls);
    }
    public function testTelegramVerificationDoesNotSendAMessage(): void
    {
        $this->vault->update('telegram', ['botToken'=>'12345:OfflineToken','enabled'=>'1']);
        $client = new class { public int $calls=0; public function getMe() { $this->calls++; return ['username'=>'offline_bot']; } };
        $gateway = new Gateway($this->vault, static fn () => $client);
        self::assertStringContainsString('@offline_bot', $gateway->test('telegram','check')); self::assertSame(1, $client->calls);
    }
    public function testWhatsAppUnknownSendIsPropagatedWithoutRetry(): void
    {
        $this->vault->update('whatsapp', ['bridgeUrl'=>'http://127.0.0.1:8787','apiKey'=>str_repeat('A',48),'allowedNumbers'=>'27821234567','enabled'=>'1']);
        $client = new class { public int $calls=0; public function sendText($number, $text) { $this->calls++; throw new RuntimeException('unknown send outcome'); } };
        $gateway = new Gateway($this->vault, static fn () => $client);
        try { $gateway->test('whatsapp','send','27821234567'); self::fail('Must propagate failure'); } catch (RuntimeException $e) { self::assertSame('unknown send outcome', $e->getMessage()); }
        self::assertSame(1, $client->calls);
    }
    public function testPluginConfigurationReadsTheSavedVault(): void
    {
        $this->vault->update('telegram', ['botToken'=>'12345:OfflineTestToken','allowedChatIds'=>'123','alertChatIds'=>'123','logLevels'=>['error'],'healthAlertsEnabled'=>'1','enabled'=>'1']);
        \Config\Services::injectMock('integrationVault', $this->vault);
        $config = new \Config\Telegram();
        self::assertSame('12345:OfflineTestToken', $config->botToken); self::assertTrue($config->healthAlertsEnabled); self::assertSame(['error'], $config->logLevels);
    }
}
// Colossians 3:23 - Whatever you do, work at it with all your heart.
