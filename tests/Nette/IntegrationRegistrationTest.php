<?php declare(strict_types = 1);

namespace MichalPospiech\Sentry\Tests\Nette;

use MichalPospiech\Sentry\Bootstrap;
use MichalPospiech\Sentry\Config;
use MichalPospiech\Sentry\Nette\SentryExtension;
use MichalPospiech\Sentry\Tests\Stub\InMemoryUserStorage;
use MichalPospiech\Sentry\Tests\Stub\RecordingTransport;
use Nette\Bridges\HttpDI\HttpExtension;
use Nette\Bridges\HttpDI\SessionExtension;
use Nette\DI\Compiler;
use Nette\DI\Container;
use Nette\DI\ContainerLoader;
use Nette\Security\SimpleIdentity;
use Nette\Security\User;
use ReflectionProperty;
use Sentry\ClientBuilder;
use Sentry\SentrySdk;
use Sentry\State\Hub;
use Tester\Assert;
use Tester\Helpers;
use Tester\TestCase;
use Tracy\Bridges\Nette\TracyExtension;
use function Sentry\captureMessage;

require __DIR__ . '/../bootstrap.php';

define('TEMP_DIR', __DIR__ . '/../../temp/integration-registration-' . getmypid());
Helpers::purge(TEMP_DIR);

/**
 * The user and session context must reach events in requests that never go through
 * Nette\Application\Application (e.g. an API served by PSR-7 middleware).
 */
class IntegrationRegistrationTest extends TestCase
{

	protected function setUp(): void
	{
		(new ReflectionProperty(Bootstrap::class, 'initialized'))->setValue(null, false);
		SentrySdk::setCurrentHub(new Hub());
	}

	public function testUserContextWithoutNetteApplication(): void
	{
		$container = $this->compile();
		$container->initialize();
		$transport = $this->recordEvents();

		$storage = $container->getByType(InMemoryUserStorage::class);
		// Registering the processor must not read the user state.
		Assert::same(0, $storage->reads);

		$container->getByType(User::class)->login(new SimpleIdentity(42, ['admin'], ['email' => 'a@example.com']));
		captureMessage('api failure');

		Assert::same('42', $transport->lastEvent()?->getUser()?->getId());
	}

	public function testNoUserWhenNotLoggedIn(): void
	{
		$container = $this->compile();
		$container->initialize();
		$transport = $this->recordEvents();

		captureMessage('anonymous failure');

		Assert::null($transport->lastEvent()?->getUser());
	}

	private function recordEvents(): RecordingTransport
	{
		$transport = new RecordingTransport();
		SentrySdk::getCurrentHub()->bindClient(
			ClientBuilder::create(Config::buildOptions(['dsn' => 'https://public@sentry.example.com/1']))
				->setTransport($transport)
				->getClient(),
		);

		return $transport;
	}

	private function compile(): Container
	{
		$loader = new ContainerLoader(TEMP_DIR, true);
		$class = $loader->load(static function (Compiler $compiler): void {
			$compiler->addExtension('tracy', new TracyExtension());
			$compiler->addExtension('http', new HttpExtension(true));
			$compiler->addExtension('session', new SessionExtension(false, true));
			$compiler->addExtension('sentry', new SentryExtension());
			$compiler->addConfig([
				'sentry' => [
					'dsn' => 'https://public@sentry.example.com/1',
					'tracyPanel' => false,
				],
				'services' => [
					'userStorage' => InMemoryUserStorage::class,
					'user' => User::class,
				],
			]);
		}, __METHOD__);

		return new $class();
	}

}

(new IntegrationRegistrationTest())->run();
