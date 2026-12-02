<?php
declare(strict_types=1);

namespace MichalPospiech\Sentry\Tests;

use MichalPospiech\Sentry\Bootstrap;
use Tester\Assert;
use Tester\TestCase;

require __DIR__ . '/bootstrap.php';

class AsyncFlushDisabledTest extends TestCase
{

	/**
	 * async_flush: false explicitly disables the shutdown handler,
	 * but init must still succeed and return a hub.
	 */
	public function testAsyncFlushExplicitlyDisabledReturnsHub(): void
	{
		self::clearEnv();
		putenv('SENTRY_ENABLED=1');
		putenv('SENTRY_DSN=https://examplePublicKey@o0.ingest.sentry.io/0');
		putenv('APP_ENV=test');

		$hub = Bootstrap::init([
			'service'     => 'test-service',
			'async_flush' => false,
		]);

		Assert::notNull($hub);
	}

	private static function clearEnv(): void
	{
		putenv('SENTRY_ENABLED');
		putenv('SENTRY_DSN');
		putenv('APP_ENV');
	}

}

(new AsyncFlushDisabledTest())->run();
