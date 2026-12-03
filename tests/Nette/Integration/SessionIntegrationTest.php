<?php
declare(strict_types=1);

namespace MichalPospiech\Sentry\Tests\Nette\Integration;

use Closure;
use MichalPospiech\Sentry\Bootstrap;
use MichalPospiech\Sentry\Nette\Integration\SessionIntegration;
use Nette\Http\Session;
use ReflectionProperty;
use Sentry\SentrySdk;
use Sentry\State\Hub;
use Sentry\State\Scope;
use Tester\Assert;
use Tester\TestCase;

require __DIR__ . '/../../bootstrap.php';

class SessionIntegrationTest extends TestCase
{

	/** @var Scope */
	private Scope $scope;

	/** @var Hub */
	private Hub $hub;

	protected function setUp(): void
	{
		$this->scope = new Scope();
		$this->hub = new Hub(null, $this->scope);
		SentrySdk::setCurrentHub($this->hub);

		// Bootstrap::tag() guards on self::$initialized - force it true so
		// configureScope() forwards the call to the current hub.
		$ref = new ReflectionProperty(Bootstrap::class, 'initialized');
		$ref->setAccessible(true);
		$ref->setValue(null, true);
	}

	protected function tearDown(): void
	{
		// Restore Bootstrap static state so other test files are not affected
		$ref = new ReflectionProperty(Bootstrap::class, 'initialized');
		$ref->setAccessible(true);
		$ref->setValue(null, false);
	}

	public function testStartedSessionSetsTag(): void
	{
		$session = $this->makeSession(true, 'sess-abc-123');
		$integration = new SessionIntegration($session);

		$integration->enrich();

		$tags = $this->getScopeTags();
		Assert::true(array_key_exists('session_id', $tags));
		Assert::same('sess-abc-123', $tags['session_id']);
	}

	public function testNotStartedSessionSkipped(): void
	{
		$session = $this->makeSession(false, 'sess-xyz-999');
		$integration = new SessionIntegration($session);

		$integration->enrich();

		$tags = $this->getScopeTags();
		Assert::false(array_key_exists('session_id', $tags));
	}

	public function testErrorIsolation(): void
	{
		// Hub whose configureScope throws - Bootstrap::tag() must swallow it
		$throwingHub = new class extends Hub {
			public function __construct()
			{
				parent::__construct(null, new Scope());
			}

			public function configureScope(callable $callback): void
			{
				throw new \RuntimeException('Hub is broken');
			}
		};

		SentrySdk::setCurrentHub($throwingHub);

		$session = $this->makeSession(true, 'sess-err-000');
		$integration = new SessionIntegration($session);

		// Must not throw
		Assert::noError(static fn () => $integration->enrich());
	}

	/** @return array<string, string> */
	private function getScopeTags(): array
	{
		return Closure::bind(fn (): array => $this->tags, $this->scope, Scope::class)();
	}

	private function makeSession(bool $isStarted, string $sessionId): Session
	{
		return new class ($isStarted, $sessionId) extends Session {
			private bool $_started;
			private string $_id;

			public function __construct(bool $isStarted, string $sessionId)
			{
				$this->_started = $isStarted;
				$this->_id = $sessionId;
			}

			public function isStarted(): bool
			{
				return $this->_started;
			}

			public function getId(): string
			{
				return $this->_id;
			}
		};
	}

}

(new SessionIntegrationTest())->run();
