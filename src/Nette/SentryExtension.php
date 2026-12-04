<?php declare(strict_types = 1);

namespace MichalPospiech\Sentry\Nette;

use MichalPospiech\Sentry\Bootstrap;
use MichalPospiech\Sentry\Nette\Integration\ApplicationIntegration;
use MichalPospiech\Sentry\Nette\Integration\PerformanceMonitor;
use MichalPospiech\Sentry\Nette\Integration\SecurityIntegration;
use MichalPospiech\Sentry\Nette\Integration\SessionIntegration;
use MichalPospiech\Sentry\Nette\Tracy\MultiLogger;
use MichalPospiech\Sentry\Nette\Tracy\SentryLogger;
use MichalPospiech\Sentry\Nette\Tracy\SentryPanel;
use Nette\Application\Application;
use Nette\DI\CompilerExtension;
use Nette\DI\Definitions\Reference;
use Nette\DI\Definitions\ServiceDefinition;
use Nette\Http\Session;
use Nette\PhpGenerator\ClassType;
use Nette\Schema\Expect;
use Nette\Schema\Schema;
use Nette\Security\User;
use Tracy\Debugger;
use Tracy\IBarPanel;
use Tracy\ILogger;
use function array_filter;
use function assert;
use function class_exists;
use function interface_exists;

final class SentryExtension extends CompilerExtension
{

	public function getConfigSchema(): Schema
	{
		return Expect::structure([
			'enabled' => Expect::bool()->nullable()->default(null),
			'dsn' => Expect::string()->nullable()->default(null),
			'require_dsn' => Expect::bool()->nullable()->default(null),
			'environment' => Expect::string()->nullable()->default(null),
			'release' => Expect::string()->nullable()->default(null),
			'server_name' => Expect::string()->nullable()->default(null),
			'sample_rate' => Expect::float()->nullable()->default(null),
			'traces_sample_rate' => Expect::float()->nullable()->default(null),
			'send_default_pii' => Expect::bool()->nullable()->default(null),
			'service' => Expect::string()->nullable()->default(null),
			'project' => Expect::string()->nullable()->default(null),
			'stack' => Expect::string()->nullable()->default(null),
			'redact_keys' => Expect::listOf('string')->mergeDefaults(false)->default([]),
			'drop_environments' => Expect::listOf('string')->mergeDefaults(false)->default([]),
			'async_flush' => Expect::bool()->nullable()->default(null),
			'flush_timeout' => Expect::int()->nullable()->default(null),
			'http_connect_timeout' => Expect::int()->nullable()->default(null),
			'http_timeout' => Expect::int()->nullable()->default(null),
			'max_value_length' => Expect::int()->nullable()->default(null),
			'ignore_exceptions' => Expect::listOf('string')->mergeDefaults(false)->default([]),
			'in_app_include' => Expect::listOf('string')->mergeDefaults(false)->default([]),
			'context_provider' => Expect::mixed()->nullable()->default(null),
			'log_url' => Expect::bool()->nullable()->default(null),
			'trust_proxy_headers' => Expect::bool()->nullable()->default(null),
			'options' => Expect::array()->default([]),
			'captureMessages' => Expect::bool()->default(true),
			'captureLevels' => Expect::listOf('string')->mergeDefaults(false)->default(
				['warning', 'error', 'exception', 'critical'],
			),
			'autowireLogger' => Expect::bool()->default(true),
			'applicationIntegration' => Expect::bool()->default(true),
			'securityIntegration' => Expect::bool()->default(true),
			'sessionIntegration' => Expect::bool()->default(true),
			'performanceMonitoring' => Expect::bool()->default(false),
			'tracyPanel' => Expect::bool()->default(true),
			'tracyCapturedEvents' => Expect::bool()->default(true),
			'tracyPanelFields' => Expect::listOf('string')->mergeDefaults(false)->default([
				'dsn',
				'environment',
				'release',
				'project',
				'service',
				'sample_rate',
				'traces_sample_rate',
			]),
		])->castTo('array');
	}

	public function loadConfiguration(): void
	{
		if (!interface_exists(ILogger::class)) {
			return;
		}

		/** @var array<string, mixed> $config */
		$config = $this->getConfig();
		$builder = $this->getContainerBuilder();

		$builder->addDefinition($this->prefix('sentryLogger'))
			->setFactory(SentryLogger::class, [$config['captureMessages'], $config['captureLevels']])
			->setAutowired(false);

		$builder->addDefinition($this->prefix('multiLogger'))
			->setFactory(MultiLogger::class)
			->setAutowired(false);

		if ($config['applicationIntegration'] && class_exists(Application::class)) {
			$builder->addDefinition($this->prefix('applicationIntegration'))
				->setFactory(ApplicationIntegration::class);
		}

		if ($config['securityIntegration'] && class_exists(User::class)) {
			$builder->addDefinition($this->prefix('securityIntegration'))
				->setFactory(SecurityIntegration::class, [
					'sendDefaultPii' => $config['send_default_pii'] ?? false,
				]);
		}

		if ($config['sessionIntegration'] && class_exists(Session::class)) {
			$builder->addDefinition($this->prefix('sessionIntegration'))
				->setFactory(SessionIntegration::class);
		}

		if ($config['performanceMonitoring'] && class_exists(Application::class)) {
			$builder->addDefinition($this->prefix('performanceMonitor'))
				->setFactory(PerformanceMonitor::class);
		}

		if ($config['tracyPanel'] && interface_exists(IBarPanel::class)) {
			$builder->addDefinition($this->prefix('panel'))
				->setFactory(SentryPanel::class, [$config])
				->setAutowired(false);
		}
	}

	public function beforeCompile(): void
	{
		if (!interface_exists(ILogger::class)) {
			return;
		}

		/** @var array<string, mixed> $config */
		$config = $this->getConfig();
		$builder = $this->getContainerBuilder();

		$tracyLoggerName = $builder->getByType(ILogger::class);
		if ($tracyLoggerName === null) {
			return;
		}

		$multiLoggerDef = $builder->getDefinition($this->prefix('multiLogger'));
		assert($multiLoggerDef instanceof ServiceDefinition);
		$multiLoggerDef->setFactory(MultiLogger::class, [
			new Reference($this->prefix('sentryLogger')),
			new Reference($tracyLoggerName),
		]);

		// The Debugger::setLogger() call generated by afterCompile() only redirects Tracy's static
		// entry point. Tracy's own DI extension registers its logger service as a
		// Debugger::getLogger() factory and materializes it earlier in the generated initialize(),
		// so that service is pinned to the plain file logger for the whole request - and anything
		// injecting Tracy\ILogger by type, such as a Nette error presenter or an API error
		// handler, would write to disk only and never reach Sentry. Autowire the MultiLogger
		// instead; the original logger keeps its own service name and MultiLogger still chains to
		// it, so file logging is unaffected.
		if ($config['autowireLogger'] === true) {
			$multiLoggerDef->setAutowired(true);
			$builder->getDefinition($tracyLoggerName)->setAutowired(false);
		}

		$appName = class_exists(Application::class) ? $builder->getByType(Application::class) : null;

		if ($appName !== null) {
			$appDef = $builder->getDefinition($appName);
			assert($appDef instanceof ServiceDefinition);

			if ($builder->hasDefinition($this->prefix('applicationIntegration'))) {
				$appDef->addSetup('$onRequest[]', [new Reference($this->prefix('applicationIntegration'))]);
			}

			if ($builder->hasDefinition($this->prefix('performanceMonitor'))) {
				$appDef->addSetup('$onRequest[]', [[new Reference($this->prefix('performanceMonitor')), 'onRequest']]);
				$appDef->addSetup('$onError[]', [[new Reference($this->prefix('performanceMonitor')), 'onError']]);
				$appDef->addSetup(
					'$onShutdown[]',
					[[new Reference($this->prefix('performanceMonitor')), 'onShutdown']],
				);
			}
		}
	}

	public function afterCompile(ClassType $class): void
	{
		// Strip null values so Config::buildOptions() env var fallbacks remain active.
		// Keys with null mean "not configured in neon" - Config::buildOptions() will read
		// env vars (SENTRY_DSN, APP_ENV, etc.) as fallback when the key is absent.
		/** @var array<string, mixed> $config */
		$config = array_filter(
			(array) $this->getConfig(),
			static fn ($v): bool => $v !== null,
		);

		$class->getMethod('initialize')->addBody(
			Bootstrap::class . '::init(?);',
			[$config],
		);

		// The user and session context is registered right after init(), not in
		// Application::$onRequest, so requests that never reach Nette\Application\Application
		// (an API served by middleware, for example) carry it too. Both integrations read their
		// state only while an event is being processed.
		foreach (['securityIntegration', 'sessionIntegration'] as $integration) {
			if ($this->getContainerBuilder()->hasDefinition($this->prefix($integration))) {
				$class->getMethod('initialize')->addBody(
					'if (' . Bootstrap::class . '::isInitialized()) { $this->getService(?)->enrich(); }',
					[$this->prefix($integration)],
				);
			}
		}

		if (
			interface_exists(ILogger::class)
			&& $this->getContainerBuilder()->hasDefinition($this->prefix('multiLogger'))
		) {
			$class->getMethod('initialize')->addBody(
				Debugger::class . '::setLogger($this->getService(?));',
				[$this->prefix('multiLogger')],
			);
		}

		if (
			interface_exists(IBarPanel::class)
			&& $this->getContainerBuilder()->hasDefinition($this->prefix('panel'))
		) {
			$class->getMethod('initialize')->addBody(
				Debugger::class . '::getBar()->addPanel($this->getService(?));',
				[$this->prefix('panel')],
			);
		}
	}

}
