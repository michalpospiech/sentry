<?php declare(strict_types = 1);

namespace MichalPospiech\Sentry\Tests;

use MichalPospiech\Sentry\Config;
use MichalPospiech\Sentry\Tests\Stub\RecordingTransport;
use Sentry\SentrySdk;
use Tester\Assert;
use Tester\TestCase;
use function Sentry\captureMessage;

require __DIR__ . '/bootstrap.php';

/**
 * Documented SDK defaults set by the package, and their overrides through `options`.
 */
class SdkDefaultsTest extends TestCase
{

	public function testDefaults(): void
	{
		$options = Config::buildOptions(['dsn' => 'https://public@sentry.example.com/1']);

		Assert::true($options['attach_stacktrace']);
		Assert::same(E_ALL, $options['error_types']);
	}

	public function testMessageEventsCarryAStackTraceByDefault(): void
	{
		$transport = RecordingTransport::install();

		captureMessage('something odd');

		Assert::notNull($transport->lastEvent()?->getStacktrace());
	}

	public function testDefaultsCanBeOverriddenThroughOptions(): void
	{
		$transport = RecordingTransport::install([
			'options' => ['attach_stacktrace' => false, 'error_types' => E_ALL & ~E_DEPRECATED],
		]);

		captureMessage('something odd');

		Assert::null($transport->lastEvent()?->getStacktrace());
		Assert::same(
			E_ALL & ~E_DEPRECATED,
			SentrySdk::getCurrentHub()->getClient()?->getOptions()->getErrorTypes(),
		);
	}

}

(new SdkDefaultsTest())->run();
