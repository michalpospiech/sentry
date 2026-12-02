<?php
declare(strict_types=1);

namespace MichalPospiech\Sentry\Tests;

use MichalPospiech\Sentry\Bootstrap;
use RuntimeException;
use Tester\Assert;
use Tester\TestCase;
use Sentry;

require __DIR__ . '/bootstrap.php';

/**
 * Verifies that capturing a large number of events during a "request" is non-blocking.
 *
 * With async_flush enabled the Sentry flush (HTTP send) happens in a shutdown handler
 * after fastcgi_finish_request(), so it does not add latency to the request cycle.
 * This test confirms that the capture loop itself is fast - no network IO occurs during it.
 *
 * Events are intercepted by a before_send hook that increments a counter and drops the event
 * (returns null), so no real HTTP traffic is produced. This makes the test deterministic and
 * environment-independent.
 */
class HighLoadTest extends TestCase
{

	private const EVENT_COUNT = 200;

	/** Conservative upper bound - 200 captures should complete in well under a second. */
	private const MAX_CAPTURE_SECONDS = 1.0;

	public function testHighLoadCapturesAreNonBlocking(): void
	{
		self::clearEnv();
		putenv('SENTRY_ENABLED=1');
		putenv('SENTRY_DSN=https://examplePublicKey@o0.ingest.sentry.io/0');
		putenv('APP_ENV=test');

		$intercepted = 0;

		Bootstrap::init([
			'service'     => 'load-test',
			'async_flush' => true,
			// Override before_send to intercept events without hitting the network.
			// array_merge in Config::buildOptions() applies this after the built-in before_send.
			'options'     => [
				'before_send' => static function () use (&$intercepted) {
					$intercepted++;

					return null; // drop - prevents any network IO during the test
				},
			],
		]);

		$start = microtime(true);

		for ($i = 0; $i < self::EVENT_COUNT; $i++) {
			Sentry\captureException(new RuntimeException("Load test error #$i"));
		}

		$elapsed = microtime(true) - $start;

		Assert::same(
			self::EVENT_COUNT,
			$intercepted,
			'All captured events must pass through before_send.'
		);

		Assert::true(
			$elapsed < self::MAX_CAPTURE_SECONDS,
			sprintf(
				'%d captures took %.4fs - expected < %.1fs. Captures should never block on network IO.',
				self::EVENT_COUNT,
				$elapsed,
				self::MAX_CAPTURE_SECONDS
			)
		);
	}

	private static function clearEnv(): void
	{
		putenv('SENTRY_ENABLED');
		putenv('SENTRY_DSN');
		putenv('APP_ENV');
	}

}

(new HighLoadTest())->run();
