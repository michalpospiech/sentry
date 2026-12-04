<?php declare(strict_types = 1);

namespace MichalPospiech\Sentry\Tests;

use MichalPospiech\Sentry\Bootstrap;
use MichalPospiech\Sentry\MissingDsnException;
use ReflectionProperty;
use Tester\Assert;
use Tester\TestCase;

require __DIR__ . '/bootstrap.php';

/**
 * Sentry switched on without a DSN must not stay a silent no-op when the application asks for it.
 */
class RequireDsnTest extends TestCase
{

	protected function setUp(): void
	{
		(new ReflectionProperty(Bootstrap::class, 'initialized'))->setValue(null, false);
		putenv('SENTRY_DSN');
		putenv('SENTRY_ENABLED');
	}

	public function testMissingDsnIsSilentByDefault(): void
	{
		Assert::null(Bootstrap::init(['enabled' => true]));
	}

	public function testMissingDsnThrowsWhenRequired(): void
	{
		Assert::exception(
			static fn () => Bootstrap::init(['enabled' => true, 'require_dsn' => true]),
			MissingDsnException::class,
			'%a%SENTRY_DSN%a%',
		);
		Assert::false(Bootstrap::isInitialized());
	}

	public function testEmptyDsnThrowsWhenRequired(): void
	{
		Assert::exception(
			static fn () => Bootstrap::init(['dsn' => '  ', 'require_dsn' => true]),
			MissingDsnException::class,
		);
	}

	public function testDisabledSentryDoesNotRequireDsn(): void
	{
		Assert::null(Bootstrap::init(['enabled' => false, 'require_dsn' => true]));

		putenv('SENTRY_ENABLED=0');
		Assert::null(Bootstrap::init(['require_dsn' => true]));
	}

	public function testDsnFromEnvironmentSatisfiesTheRequirement(): void
	{
		putenv('SENTRY_DSN=https://public@sentry.example.com/1');

		Assert::notNull(Bootstrap::init(['require_dsn' => true]));
	}

}

(new RequireDsnTest())->run();
