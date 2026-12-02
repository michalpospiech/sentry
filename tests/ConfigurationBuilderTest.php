<?php declare(strict_types = 1);

namespace MichalPospiech\Sentry\Tests;

use MichalPospiech\Sentry\Config;
use MichalPospiech\Sentry\ConfigurationBuilder;
use ReflectionClass;
use Sentry\Options;
use Tester\Assert;
use Tester\TestCase;
use function array_map;
use function putenv;
use function sort;

require __DIR__ . '/bootstrap.php';

class ConfigurationBuilderTest extends TestCase
{

	public function testBuildReturnsEmptyArrayByDefault(): void
	{
		Assert::same([], ConfigurationBuilder::create()->build());
	}

	public function testBuilderExposesPropertiesAndFluentMethodsForAllSentryInitOptions(): void
	{
		$reflection = new ReflectionClass(ConfigurationBuilder::class);
		$properties = array_map(
			static function ($property): string {
				return $property->getName();
			},
			$reflection->getProperties()
		);
		$methods = array_map(
			static function ($method): string {
				return $method->getName();
			},
			$reflection->getMethods()
		);

		$expectedProperties = self::expectedPropertyNames();
		$expectedMethods = self::expectedMethodNames();

		sort($properties);
		sort($methods);
		sort($expectedProperties);
		sort($expectedMethods);

		Assert::same($expectedProperties, $properties);
		Assert::same($expectedMethods, $methods);
	}

	public function testBuildReturnsOnlyConfiguredNonNullValues(): void
	{
		$beforeSend = static function ($event) {
			return $event;
		};
		$beforeSendMetric = static function ($metric) {
			return $metric;
		};

		$config = ConfigurationBuilder::create()
			->withDsn(false)
			->withEnvironment('dev')
			->withEnableTracing(false)
			->withAttachStacktrace(false)
			->withHttpSslNativeCa(false)
			->withContextLines(0)
			->withIgnoreTransactions([])
			->withBeforeSend($beforeSend)
			->withBeforeSendMetric($beforeSendMetric)
			->withClassSerializers([])
			->withSpotlight('http://localhost:8969')
			->withRelease(null)
			->build();

		Assert::same([
			'attach_stacktrace' => false,
			'before_send' => $beforeSend,
			'before_send_metric' => $beforeSendMetric,
			'class_serializers' => [],
			'context_lines' => 0,
			'dsn' => false,
			'enable_tracing' => false,
			'environment' => 'dev',
			'http_ssl_native_ca' => false,
			'ignore_transactions' => [],
			'spotlight' => 'http://localhost:8969',
		], $config);
	}

	public function testBuildPreservesBootstrapFallbacks(): void
	{
		self::clearEnv();
		putenv('SENTRY_DSN=https://examplePublicKey@o0.ingest.sentry.io/0');
		putenv('APP_ENV=staging');
		putenv('SENTRY_HTTP_CONNECT_TIMEOUT=2');
		putenv('SENTRY_HTTP_TIMEOUT=5');

		$options = Config::buildOptions(ConfigurationBuilder::create()->build());

		Assert::same('https://examplePublicKey@o0.ingest.sentry.io/0', $options['dsn']);
		Assert::same('staging', $options['environment']);
		Assert::same(2, $options['http_connect_timeout']);
		Assert::same(5, $options['http_timeout']);
	}

	public function testBuildOmitsValuesResetBackToNull(): void
	{
		$config = ConfigurationBuilder::create()
			->withEnvironment('dev')
			->withEnvironment(null)
			->build();

		Assert::same([], $config);
	}

	public function testBuildOutputIsAcceptedByInstalledSentryOptions(): void
	{
		$beforeSendMetric = static function ($metric) {
			return $metric;
		};

		$config = ConfigurationBuilder::create()
			->withDsn(false)
			->withEnableTracing(true)
			->withBeforeSendMetric($beforeSendMetric)
			->withClassSerializers([])
			->withSpotlight('http://localhost:8969')
			->withStrictTracePropagation(false)
			->build();

		$options = new Options($config);

		Assert::type(Options::class, $options);
	}

	private static function clearEnv(): void
	{
		putenv('SENTRY_DSN');
		putenv('APP_ENV');
		putenv('SENTRY_ENVIRONMENT');
		putenv('SENTRY_HTTP_CONNECT_TIMEOUT');
		putenv('SENTRY_HTTP_TIMEOUT');
	}

	/**
	 * @return list<string>
	 */
	private static function expectedPropertyNames(): array
	{
		return [
			'attachMetricCodeLocations',
			'attachStacktrace',
			'beforeBreadcrumb',
			'beforeSend',
			'beforeSendCheckIn',
			'beforeSendMetric',
			'beforeSendMetrics',
			'beforeSendLog',
			'beforeSendTransaction',
			'captureSilencedErrors',
			'classSerializers',
			'contextLines',
			'defaultIntegrations',
			'dsn',
			'enableMetrics',
			'enableLogs',
			'enableTracing',
			'environment',
			'errorTypes',
			'httpClient',
			'httpCompression',
			'httpConnectTimeout',
			'httpSslNativeCa',
			'httpProxy',
			'httpProxyAuthentication',
			'httpSslVerifyPeer',
			'httpTimeout',
			'httpEnableCurlShareHandle',
			'ignoreExceptions',
			'ignoreTransactions',
			'inAppExclude',
			'inAppInclude',
			'integrations',
			'logger',
			'logFlushThreshold',
			'metricFlushThreshold',
			'maxBreadcrumbs',
			'maxRequestBodySize',
			'maxValueLength',
			'orgId',
			'prefixes',
			'profilesSampleRate',
			'release',
			'sampleRate',
			'sendDefaultPii',
			'serverName',
			'spotlight',
			'spotlightUrl',
			'strictTraceContinuation',
			'strictTracePropagation',
			'tags',
			'tracePropagationTargets',
			'tracesSampleRate',
			'tracesSampler',
			'transport',
		];
	}

	/**
	 * @return list<string>
	 */
	private static function expectedMethodNames(): array
	{
		return [
			'__construct',
			'build',
			'create',
			'withAttachMetricCodeLocations',
			'withAttachStacktrace',
			'withBeforeBreadcrumb',
			'withBeforeSend',
			'withBeforeSendCheckIn',
			'withBeforeSendMetric',
			'withBeforeSendMetrics',
			'withBeforeSendLog',
			'withBeforeSendTransaction',
			'withCaptureSilencedErrors',
			'withClassSerializers',
			'withContextLines',
			'withDefaultIntegrations',
			'withDsn',
			'withEnableMetrics',
			'withEnableLogs',
			'withEnableTracing',
			'withEnvironment',
			'withErrorTypes',
			'withHttpClient',
			'withHttpCompression',
			'withHttpConnectTimeout',
			'withHttpEnableCurlShareHandle',
			'withHttpProxy',
			'withHttpProxyAuthentication',
			'withHttpSslNativeCa',
			'withHttpSslVerifyPeer',
			'withHttpTimeout',
			'withIgnoreExceptions',
			'withIgnoreTransactions',
			'withInAppExclude',
			'withInAppInclude',
			'withIntegrations',
			'withLogFlushThreshold',
			'withLogger',
			'withMaxBreadcrumbs',
			'withMaxRequestBodySize',
			'withMaxValueLength',
			'withMetricFlushThreshold',
			'withOrgId',
			'withPrefixes',
			'withProfilesSampleRate',
			'withRelease',
			'withSampleRate',
			'withSendDefaultPii',
			'withServerName',
			'withSpotlight',
			'withSpotlightUrl',
			'withStrictTraceContinuation',
			'withStrictTracePropagation',
			'withTags',
			'withTracePropagationTargets',
			'withTracesSampleRate',
			'withTracesSampler',
			'withTransport',
		];
	}

}

(new ConfigurationBuilderTest())->run();
