<?php

declare(strict_types=1);

namespace MageSuite\ExtendedException\Test\Integration\Processor;

class ExtraDataProcessorTest extends \PHPUnit\Framework\TestCase
{
    protected ?\MageSuite\ExtendedException\Processor\ExtraDataProcessor $extraDataProcessor = null;
    protected array $originalGlobals = [];

    protected function setUp(): void
    {
        $this->extraDataProcessor = \Magento\TestFramework\Helper\Bootstrap::getObjectManager()->create(\MageSuite\ExtendedException\Processor\ExtraDataProcessor::class);
        $this->originalGlobals = [$_GET, $_POST, $_COOKIE, $_SERVER];
    }

    protected function tearDown(): void
    {
        [$_GET, $_POST, $_COOKIE, $_SERVER] = $this->originalGlobals;
    }

    #[\Magento\TestFramework\Fixture\Config('extended_exception/processors/extra_data_processor', '1', 'store', 'default')]
    public function testItDoesNotPutCredentialsIntoLogRecord(): void
    {
        $_GET = ['token' => 'reset-token-value', 'page' => '2'];
        $_POST = ['login' => ['username' => 'customer', 'password' => 'nested-password-value'], 'payment' => ['cc_number' => '4111111111111111']];
        $_COOKIE = ['PHPSESSID' => 'session-cookie-value'];
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer bearer-token-value';
        $_SERVER['HTTP_COOKIE'] = 'PHPSESSID=session-cookie-value';
        $_SERVER['DB_PASSWORD'] = 'environment-secret-value';
        $_SERVER['REQUEST_METHOD'] = 'POST';

        $record = $this->extraDataProcessor->__invoke($this->createLogRecord());
        $serializedExtra = var_export($record->extra, true);

        foreach (['reset-token-value', 'nested-password-value', '4111111111111111', 'session-cookie-value', 'bearer-token-value', 'environment-secret-value'] as $secret) {
            $this->assertStringNotContainsString($secret, $serializedExtra);
        }

        $this->assertArrayNotHasKey('session', $record->extra);
        $this->assertSame('customer', $record->extra['post']['login']['username']);
        $this->assertSame('2', $record->extra['get']['page']);
        $this->assertSame(['PHPSESSID'], $record->extra['cookies']);
        $this->assertSame('POST', $record->extra['server']['REQUEST_METHOD']);
    }

    protected function createLogRecord(): \Monolog\LogRecord
    {
        return new \Monolog\LogRecord(new \DateTimeImmutable(), 'main', \Monolog\Level::Error, 'Test message');
    }
}
