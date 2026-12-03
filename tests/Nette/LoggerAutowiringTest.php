<?php declare(strict_types=1);

namespace MichalPospiech\Sentry\Tests\Nette;

use Closure;
use MichalPospiech\Sentry\Nette\SentryExtension;
use MichalPospiech\Sentry\Nette\Tracy\MultiLogger;
use MichalPospiech\Sentry\Nette\Tracy\SentryLogger;
use Nette\DI\Compiler;
use Nette\DI\Container;
use Nette\DI\ContainerLoader;
use Tester\Assert;
use Tester\Helpers;
use Tester\TestCase;
use Tracy\Bridges\Nette\TracyExtension;
use Tracy\Debugger;
use Tracy\ILogger;

require __DIR__ . '/../bootstrap.php';

define('TEMP_DIR', __DIR__ . '/../../temp/logger-autowiring-' . getmypid());
Helpers::purge(TEMP_DIR);

/**
 * Tracy's DI extension registers its logger service as a Debugger::getLogger() factory, which the
 * generated initialize() materializes before the SentryExtension redirects Tracy's static entry
 * point. Whatever is autowired for Tracy\ILogger is therefore what every error presenter and error
 * handler in the application logs through - it has to be the MultiLogger, not the plain file logger.
 */
class LoggerAutowiringTest extends TestCase
{

	public function testMultiLoggerIsAutowiredByDefault(): void
	{
		$container = $this->compile([]);

		Assert::type(MultiLogger::class, $container->getByType(ILogger::class));
	}

	public function testAutowiredMultiLoggerStillChainsToTracyLogger(): void
	{
		$container = $this->compile([]);
		$multiLogger = $container->getByType(ILogger::class);

		$loggers = Closure::bind(fn (): array => $this->loggers, $multiLogger, MultiLogger::class)();

		Assert::count(2, $loggers);
		Assert::type(SentryLogger::class, $loggers[0]);
		Assert::same(Debugger::getLogger(), $loggers[1]);
	}

	public function testTracyLoggerStaysAvailableUnderItsOwnName(): void
	{
		$container = $this->compile([]);

		Assert::same(Debugger::getLogger(), $container->getService('tracy.logger'));
	}

	public function testAutowireLoggerCanBeDisabled(): void
	{
		$container = $this->compile(['autowireLogger' => false]);

		Assert::same(Debugger::getLogger(), $container->getByType(ILogger::class));
	}

	/**
	 * @param array<string, mixed> $sentryConfig
	 */
	private function compile(array $sentryConfig): Container
	{
		// The presenter/user/session integrations would pull in services this container does not
		// have; only the Tracy bridge is under test here.
		$sentryConfig += [
			'applicationIntegration' => false,
			'securityIntegration' => false,
			'sessionIntegration' => false,
			'tracyPanel' => false,
		];

		$loader = new ContainerLoader(TEMP_DIR, true);
		$class = $loader->load(static function (Compiler $compiler) use ($sentryConfig): void {
			$compiler->addExtension('tracy', new TracyExtension());
			$compiler->addExtension('sentry', new SentryExtension());
			$compiler->addConfig(['sentry' => $sentryConfig]);
		}, serialize($sentryConfig));

		// initialize() is deliberately not called: it would run Bootstrap::init() and replace the
		// process-wide Tracy logger, which the assertions here compare against.
		return new $class();
	}

}

(new LoggerAutowiringTest())->run();
