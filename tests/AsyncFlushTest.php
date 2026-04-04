<?php
declare(strict_types=1);

use eSportsCZ\Sentry\Bootstrap;

require __DIR__ . '/bootstrap.php';

class AsyncFlushTest extends Tester\TestCase
{

	/**
	 * async_flush is enabled by default - without DSN it must still be a no-op.
	 */
	public function testDefaultAsyncFlushWithoutDsnIsNoOp(): void
	{
		self::clearEnv();
		putenv('SENTRY_ENABLED=1');

		$hub = Bootstrap::init([
			'service' => 'test-service',
		]);

		Tester\Assert::null($hub);
	}

	/**
	 * async_flush is enabled by default - with a valid DSN the hub is returned
	 * and the shutdown handler is registered automatically.
	 */
	public function testDefaultAsyncFlushWithDsnReturnsHub(): void
	{
		self::clearEnv();
		putenv('SENTRY_ENABLED=1');
		putenv('SENTRY_DSN=https://examplePublicKey@o0.ingest.sentry.io/0');
		putenv('APP_ENV=test');

		$hub = Bootstrap::init([
			'service' => 'test-service',
		]);

		Tester\Assert::notNull($hub);
	}

	private static function clearEnv(): void
	{
		putenv('SENTRY_ENABLED');
		putenv('SENTRY_DSN');
		putenv('APP_ENV');
	}

}

(new AsyncFlushTest())->run();
