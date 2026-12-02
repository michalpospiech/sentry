<?php
declare(strict_types=1);

namespace MichalPospiech\Sentry\Tests;

use MichalPospiech\Sentry\Config;
use Tester\Assert;
use Tester\TestCase;

require __DIR__ . '/bootstrap.php';
class ConfigTest extends TestCase
{

	public function testDisabledSentry(): void
	{
		self::clearEnv();
		putenv('SENTRY_ENABLED=0');
		putenv('SENTRY_DSN=https://examplePublicKey@o0.ingest.sentry.io/0');

		$options = Config::buildOptions();
		Assert::same([], $options);
	}

	public function testMissingDsn(): void
	{
		self::clearEnv();
		putenv('SENTRY_ENABLED=1');

		$options = Config::buildOptions();
		Assert::same([], $options);
	}

	public function testBasicOptions(): void
	{
		self::clearEnv();
		putenv('SENTRY_ENABLED=1');
		putenv('SENTRY_DSN=https://examplePublicKey@o0.ingest.sentry.io/0');
		putenv('APP_ENV=staging');
		putenv('SENTRY_SAMPLE_RATE=0.25');
		putenv('SENTRY_TRACES_SAMPLE_RATE=0');
		putenv('SENTRY_SEND_DEFAULT_PII=true');
		putenv('BITBUCKET_COMMIT=abc123');
		putenv('HOSTNAME=my-host');

		$options = Config::buildOptions([]);

		Assert::same('https://examplePublicKey@o0.ingest.sentry.io/0', $options['dsn']);
		Assert::same('staging', $options['environment']);
		Assert::same('abc123', $options['release']);
		Assert::same('my-host', $options['server_name']);

		Assert::type('float', $options['sample_rate']);
		Assert::same(0.25, $options['sample_rate']);

		Assert::type('float', $options['traces_sample_rate']);
		Assert::same(0.0, $options['traces_sample_rate']);

		Assert::true($options['send_default_pii']);

		Assert::true($options['attach_stacktrace']);
		Assert::same(E_ALL, $options['error_types']);

		Assert::true(isset($options['before_send']));
		Assert::true(is_callable($options['before_send']));
	}

	public function testInAppIncludeAndRawOptionsMerge(): void
	{
		self::clearEnv();
		putenv('SENTRY_ENABLED=1');
		putenv('SENTRY_DSN=https://examplePublicKey@o0.ingest.sentry.io/0');

		$options = Config::buildOptions([
			'in_app_include' => ['App\\', 'MichalPospiech\\'],
			'options' => [
				'max_breadcrumbs' => 50,
			],
		]);

		Assert::same(['App\\', 'MichalPospiech\\'], $options['in_app_include']);
		Assert::same(50, $options['max_breadcrumbs']);
	}

	private static function clearEnv(): void
	{
		putenv('SENTRY_ENABLED');
		putenv('SENTRY_DSN');
		putenv('APP_ENV');
		putenv('SENTRY_ENVIRONMENT');
		putenv('SENTRY_SAMPLE_RATE');
		putenv('SENTRY_TRACES_SAMPLE_RATE');
		putenv('SENTRY_SEND_DEFAULT_PII');
		putenv('APP_VERSION');
		putenv('SENTRY_RELEASE');
		putenv('BITBUCKET_COMMIT');
		putenv('GIT_COMMIT');
		putenv('CI_COMMIT_SHA');
		putenv('GITHUB_SHA');
		putenv('HOSTNAME');
		putenv('SENTRY_SERVER_NAME');
	}
}

(new ConfigTest())->run();
