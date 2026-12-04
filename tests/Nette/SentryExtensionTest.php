<?php declare(strict_types=1);

namespace MichalPospiech\Sentry\Tests\Nette;

use MichalPospiech\Sentry\Nette\SentryExtension;
use Nette\Schema\Processor;
use Nette\Schema\ValidationException;
use Tester\Assert;
use Tester\TestCase;

require __DIR__ . '/../bootstrap.php';

class SentryExtensionTest extends TestCase
{

	private SentryExtension $extension;

	private Processor $processor;

	protected function setUp(): void
	{
		$this->extension = new SentryExtension();
		$this->processor = new Processor();
	}

	public function testSchemaDefaults(): void
	{
		$schema = $this->extension->getConfigSchema();
		$config = $this->processor->process($schema, []);

		Assert::null($config['dsn']);
		Assert::null($config['environment']);
		Assert::null($config['sample_rate']);
		Assert::same([], $config['redact_keys']);
		Assert::same([], $config['drop_environments']);
		Assert::true($config['captureMessages']);
		Assert::same(['warning', 'error', 'exception', 'critical'], $config['captureLevels']);
		Assert::true($config['applicationIntegration']);
		Assert::false($config['performanceMonitoring']);
		Assert::true($config['autowireLogger']);
	}

	public function testRequireDsnIsPassedThrough(): void
	{
		$schema = $this->extension->getConfigSchema();

		Assert::null($this->processor->process($schema, [])['require_dsn']);
		Assert::true($this->processor->process($schema, ['require_dsn' => true])['require_dsn']);
	}

	public function testAutowireLoggerCanBeDisabled(): void
	{
		$schema = $this->extension->getConfigSchema();
		$config = $this->processor->process($schema, ['autowireLogger' => false]);

		Assert::false($config['autowireLogger']);
	}

	public function testSchemaReturnsArray(): void
	{
		$schema = $this->extension->getConfigSchema();
		$config = $this->processor->process($schema, []);

		Assert::true(is_array($config));
	}

	public function testSchemaDsnPassthrough(): void
	{
		$schema = $this->extension->getConfigSchema();
		$config = $this->processor->process($schema, ['dsn' => 'https://x@sentry.io/1']);

		Assert::same('https://x@sentry.io/1', $config['dsn']);
	}

	public function testSchemaOptionsPassthrough(): void
	{
		$schema = $this->extension->getConfigSchema();
		$config = $this->processor->process($schema, ['options' => ['max_breadcrumbs' => 50]]);

		Assert::same(50, $config['options']['max_breadcrumbs']);
	}

	public function testSchemaRejectsUnknownKey(): void
	{
		$schema = $this->extension->getConfigSchema();

		Assert::exception(function () use ($schema): void {
			$this->processor->process($schema, ['unknown_key' => 'value']);
		}, ValidationException::class);
	}

	public function testNullStrippingPreservesEnvFallbacks(): void
	{
		$schema = $this->extension->getConfigSchema();
		$config = $this->processor->process($schema, []);

		// Simulate afterCompile null-stripping
		$stripped = array_filter($config, static fn ($v): bool => $v !== null);

		// Nullable keys (dsn, environment, etc.) are absent after stripping - env var fallbacks remain active
		Assert::false(array_key_exists('dsn', $stripped));
		Assert::false(array_key_exists('environment', $stripped));
		Assert::false(array_key_exists('sample_rate', $stripped));
	}

	public function testNullStrippingKeepsEmptyArrays(): void
	{
		$schema = $this->extension->getConfigSchema();
		$config = $this->processor->process($schema, ['redact_keys' => []]);

		// Simulate afterCompile null-stripping
		$stripped = array_filter($config, static fn ($v): bool => $v !== null);

		// Empty arrays survive null-stripping - they are not null
		Assert::true(array_key_exists('redact_keys', $stripped));
		Assert::same([], $stripped['redact_keys']);
	}

	public function testNullStrippingKeepsFalseValues(): void
	{
		$schema = $this->extension->getConfigSchema();
		$config = $this->processor->process($schema, ['async_flush' => false]);

		// Simulate afterCompile null-stripping
		$stripped = array_filter($config, static fn ($v): bool => $v !== null);

		// false survives null-stripping - it is an explicit user choice, not null
		Assert::true(array_key_exists('async_flush', $stripped));
		Assert::false($stripped['async_flush']);
	}

	public function testTracyPanelDefaultEnabled(): void
	{
		$schema = $this->extension->getConfigSchema();
		$config = $this->processor->process($schema, []);

		Assert::true($config['tracyPanel']);
	}

	public function testTracyPanelCanBeDisabled(): void
	{
		$schema = $this->extension->getConfigSchema();
		$config = $this->processor->process($schema, ['tracyPanel' => false]);

		Assert::false($config['tracyPanel']);
	}

	public function testAllSchemaKeys(): void
	{
		$schema = $this->extension->getConfigSchema();

		$fullConfig = [
			'enabled'              => true,
			'dsn'                  => 'https://x@sentry.io/1',
			'require_dsn'          => true,
			'environment'          => 'production',
			'release'              => 'v1.0.0',
			'server_name'          => 'web-01',
			'sample_rate'          => 1.0,
			'traces_sample_rate'   => 0.5,
			'send_default_pii'     => false,
			'service'              => 'api',
			'project'              => 'my-project',
			'stack'                => 'nette',
			'redact_keys'          => ['password', 'token'],
			'drop_environments'    => ['local'],
			'async_flush'          => true,
			'flush_timeout'        => 2,
			'http_connect_timeout' => 5,
			'http_timeout'         => 10,
			'max_value_length'     => 512,
			'ignore_exceptions'    => ['RuntimeException'],
			'in_app_include'       => ['App\\'],
			'context_provider'     => null,
			'log_url'              => true,
			'trust_proxy_headers'  => false,
			'options'              => ['max_breadcrumbs' => 50],
			'captureMessages'      => true,
			'captureLevels'        => ['error', 'critical'],
			'autowireLogger'       => true,
			'applicationIntegration' => true,
			'securityIntegration'    => true,
			'sessionIntegration'     => true,
			'performanceMonitoring'  => false,
			'tracyPanel'             => true,
			'tracyCapturedEvents'    => true,
			'tracyPanelFields'       => ['dsn', 'environment'],
		];

		// Should not throw - all documented keys are valid
		$config = $this->processor->process($schema, $fullConfig);

		Assert::true(is_array($config));
		Assert::same('https://x@sentry.io/1', $config['dsn']);
		Assert::same(['password', 'token'], $config['redact_keys']);
		Assert::same(['error', 'critical'], $config['captureLevels']);
	}

}

(new SentryExtensionTest())->run();
