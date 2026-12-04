<?php
declare(strict_types=1);

namespace MichalPospiech\Sentry\Tests\Nette\Integration;

use Closure;
use MichalPospiech\Sentry\Bootstrap;
use MichalPospiech\Sentry\Nette\Integration\SessionIntegration;
use Nette\Http\Session;
use ReflectionProperty;
use Sentry\Event;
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

	public function testStartedSessionSetsHashedTag(): void
	{
		$session = $this->makeSession(true, 'sess-abc-123');
		$integration = new SessionIntegration($session);

		$integration->enrich();

		$tags = $this->processEvent()->getTags();
		// The raw ID would let anyone who can read the event take over the session.
		Assert::same(substr(hash('sha256', 'sess-abc-123'), 0, 16), $tags['session_id'] ?? null);
		Assert::notContains('sess-abc-123', implode(' ', $tags));
	}

	public function testNotStartedSessionSkipped(): void
	{
		$session = $this->makeSession(false, 'sess-xyz-999');
		$integration = new SessionIntegration($session);

		$integration->enrich();

		Assert::false(array_key_exists('session_id', $this->processEvent()->getTags()));
	}

	public function testSessionIsReadWhenTheEventIsCreated(): void
	{
		// Registered at container initialization, before any request handling starts the session.
		$started = false;
		$session = $this->makeSession(static function () use (&$started): bool {
			return $started;
		}, 'sess-late-1');
		$integration = new SessionIntegration($session);
		$integration->enrich();

		$started = true;

		Assert::same(substr(hash('sha256', 'sess-late-1'), 0, 16), $this->processEvent()->getTags()['session_id'] ?? null);
	}

	public function testEnrichRegistersTheProcessorOnce(): void
	{
		$session = $this->makeSession(true, 'sess-once');
		$integration = new SessionIntegration($session);

		$integration->enrich();
		$integration->enrich();

		Assert::count(1, Closure::bind(fn (): array => $this->eventProcessors, $this->scope, Scope::class)());
	}

	public function testErrorIsolation(): void
	{
		// Hub whose configureScope throws - enrich() must swallow it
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

	private function processEvent(): Event
	{
		$event = $this->scope->applyToEvent(Event::createEvent());
		Assert::notNull($event);

		return $event;
	}

	/**
	 * @param bool|Closure(): bool $isStarted
	 */
	private function makeSession(bool|Closure $isStarted, string $sessionId): Session
	{
		return new class ($isStarted, $sessionId) extends Session {
			/** @var Closure(): bool */
			private Closure $started;
			private string $_id;

			public function __construct(bool|Closure $isStarted, string $sessionId)
			{
				$this->started = $isStarted instanceof Closure ? $isStarted : static fn (): bool => $isStarted;
				$this->_id = $sessionId;
			}

			public function isStarted(): bool
			{
				return ($this->started)();
			}

			public function getId(): string
			{
				return $this->_id;
			}
		};
	}

}

(new SessionIntegrationTest())->run();
