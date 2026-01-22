<?php
declare(strict_types=1);

use eSportsCZ\Sentry\Config;

require __DIR__ . '/bootstrap.php';
class ConfigTest extends Tester\TestCase
{

	public function testDisabledSentry(): void
	{
		self::clearEnv();
		putenv('SENTRY_ENABLED=0');
		putenv('SENTRY_DSN=https://examplePublicKey@o0.ingest.sentry.io/0');

		$options = Config::buildOptions();
		Tester\Assert::same([], $options);
	}

	public function testMissingDsn(): void
	{
		self::clearEnv();
		putenv('SENTRY_ENABLED=1');

		$options = Config::buildOptions();
		Tester\Assert::same([], $options);
	}

	public function basicOptions(): void
	{
		self::clearEnv();
		putenv('SENTRY_ENABLED=1');
		putenv('SENTRY_DSN=https://examplePublicKey@o0.ingest.sentry.io/0');
		putenv('APP_ENV=staging');
		putenv('SENTRY_SAMPLE_RATE=0.25');
		putenv('SENTRY_TRACES_SAMPLE_RATE=0'); // explicitně
		putenv('SENTRY_SEND_DEFAULT_PII=true');
		putenv('BITBUCKET_COMMIT=abc123');
		putenv('HOSTNAME=my-host');

		$options = Config::buildOptions([]);

		Tester\Assert::same('https://examplePublicKey@o0.ingest.sentry.io/0', $options['dsn']);
		Tester\Assert::same('staging', $options['environment']);
		Tester\Assert::same('abc123', $options['release']);
		Tester\Assert::same('my-host', $options['server_name']);

		Tester\Assert::type('float', $options['sample_rate']);
		Tester\Assert::same(0.25, $options['sample_rate']);

		Tester\Assert::type('float', $options['traces_sample_rate']);
		Tester\Assert::same(0.0, $options['traces_sample_rate']);

		Tester\Assert::true($options['send_default_pii']);

		Tester\Assert::true($options['attach_stacktrace']);
		Tester\Assert::same(E_ALL, $options['error_types']);

		Tester\Assert::true(isset($options['before_send']));
		Tester\Assert::true(is_callable($options['before_send']));
	}

	public function testInAppIncludeAndRawOptionsMerge(): void
	{
		self::clearEnv();
		putenv('SENTRY_ENABLED=1');
		putenv('SENTRY_DSN=https://examplePublicKey@o0.ingest.sentry.io/0');

		$options = Config::buildOptions([
			'in_app_include' => ['App\\', 'eSportsCZ\\'],
			'options' => [
				'max_breadcrumbs' => 50,
			],
		]);

		Tester\Assert::same(['App\\', 'eSportsCZ\\'], $options['in_app_include']);
		Tester\Assert::same(50, $options['max_breadcrumbs']);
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
		putenv('HOSTNAME');
		putenv('SENTRY_SERVER_NAME');
	}
}

(new ConfigTest())->run();
