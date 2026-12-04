<?php declare(strict_types = 1);

namespace MichalPospiech\Sentry\Tests;

use Closure;
use MichalPospiech\Sentry\Bootstrap;
use ReflectionProperty;
use Tester\Assert;
use Tester\TestCase;

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/Stub/fastcgi_finish_request.php';

class AsyncFlushTest extends TestCase
{

	protected function setUp(): void
	{
		self::resetBootstrap();
		$GLOBALS['fastcgiFinishRequestCalls'] = [];
		putenv('SENTRY_ENABLED=1');
		putenv('SENTRY_DSN=https://examplePublicKey@o0.ingest.sentry.io/0');
	}

	protected function tearDown(): void
	{
		self::resetBootstrap();
		putenv('SENTRY_ENABLED');
		putenv('SENTRY_DSN');
	}

	public function testAsyncFlushIsDisabledByDefault(): void
	{
		Assert::notNull(Bootstrap::init(['service' => 'test-service']));

		Assert::false(self::shutdownHandlerRegistered());
	}

	public function testAsyncFlushCanBeEnabled(): void
	{
		Assert::notNull(Bootstrap::init(['service' => 'test-service', 'async_flush' => true]));

		Assert::true(self::shutdownHandlerRegistered());
	}

	public function testWithoutDsnNothingIsRegistered(): void
	{
		putenv('SENTRY_DSN');

		Assert::null(Bootstrap::init(['async_flush' => true]));
		Assert::false(self::shutdownHandlerRegistered());
	}

	public function testSessionIsWrittenBeforeTheResponseIsFinished(): void
	{
		Bootstrap::init(['async_flush' => true]);
		self::startSession();
		$_SESSION['csrf'] = 'token-1';

		self::runShutdownHandler();

		// The session was closed (and therefore written) before fastcgi_finish_request() ran.
		Assert::same([PHP_SESSION_NONE], $GLOBALS['fastcgiFinishRequestCalls']);
		Assert::same(PHP_SESSION_NONE, session_status());
	}

	public function testRequestIsFinishedOnlyOnce(): void
	{
		Bootstrap::init(['async_flush' => true]);

		// The application finished the response itself through the package helper...
		Bootstrap::finishRequest();
		// ...so the shutdown handler must not do it again.
		self::runShutdownHandler();
		Bootstrap::finishRequest();

		Assert::count(1, $GLOBALS['fastcgiFinishRequestCalls']);
	}

	public function testFinishRequestClosesSession(): void
	{
		self::startSession();

		Bootstrap::finishRequest();

		Assert::same([PHP_SESSION_NONE], $GLOBALS['fastcgiFinishRequestCalls']);
	}

	private static function startSession(): void
	{
		ini_set('session.use_cookies', '0');
		ini_set('session.cache_limiter', '');
		session_save_path(sys_get_temp_dir());
		session_id('asyncflushtest' . getmypid());
		session_start();
		Assert::same(PHP_SESSION_ACTIVE, session_status());
	}

	private static function shutdownHandlerRegistered(): bool
	{
		return (bool) (new ReflectionProperty(Bootstrap::class, 'shutdownHandlerRegistered'))->getValue();
	}

	private static function runShutdownHandler(): void
	{
		Closure::bind(static fn () => Bootstrap::finishRequestAndFlush(1), null, Bootstrap::class)();
	}

	private static function resetBootstrap(): void
	{
		foreach (['initialized' => false, 'shutdownHandlerRegistered' => false, 'requestFinished' => false] as $name => $value) {
			(new ReflectionProperty(Bootstrap::class, $name))->setValue(null, $value);
		}
	}

}

(new AsyncFlushTest())->run();
