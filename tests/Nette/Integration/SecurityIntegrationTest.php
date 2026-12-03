<?php
declare(strict_types=1);

namespace MichalPospiech\Sentry\Tests\Nette\Integration;

use MichalPospiech\Sentry\Nette\Integration\SecurityIntegration;
use Nette\Security\IIdentity;
use Nette\Security\SimpleIdentity;
use Nette\Security\User;
use Nette\Security\UserStorage;
use Sentry\Event;
use Sentry\SentrySdk;
use Sentry\State\Hub;
use Sentry\State\Scope;
use Tester\Assert;
use Tester\TestCase;

require __DIR__ . '/../../bootstrap.php';

class SecurityIntegrationTest extends TestCase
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
	}

	public function testLoggedInUserSetsId(): void
	{
		$identity = new SimpleIdentity(42, [], []);
		$user = $this->makeUser(true, $identity);
		$integration = new SecurityIntegration($user, false);

		$integration->enrich();

		// Scope must stay untouched until the event processor fires
		Assert::null($this->scope->getUser());

		$event = $this->runProcessors();
		$userData = $event->getUser();
		Assert::notNull($userData);
		Assert::same('42', $userData->getId());
	}

	public function testSendDefaultPiiIncludesEmailAndRoles(): void
	{
		$identity = new SimpleIdentity(123, ['admin', 'editor'], ['email' => 'test@example.com']);
		$user = $this->makeUser(true, $identity);
		$integration = new SecurityIntegration($user, true);

		$integration->enrich();

		$event = $this->runProcessors();
		$userData = $event->getUser();
		Assert::notNull($userData);
		Assert::same('123', $userData->getId());
		Assert::same('test@example.com', $userData->getEmail());
		Assert::same('admin, editor', $userData->getMetadata()['roles'] ?? null);
	}

	public function testSendDefaultPiiFalseExcludesEmail(): void
	{
		$identity = new SimpleIdentity(99, ['member'], ['email' => 'nopii@example.com']);
		$user = $this->makeUser(true, $identity);
		$integration = new SecurityIntegration($user, false);

		$integration->enrich();

		$event = $this->runProcessors();
		$userData = $event->getUser();
		Assert::notNull($userData);
		Assert::same('99', $userData->getId());
		Assert::null($userData->getEmail());
	}

	public function testAnonymousUserSkipped(): void
	{
		$user = $this->makeUser(false, null);
		$integration = new SecurityIntegration($user, false);

		$integration->enrich();

		$event = $this->runProcessors();
		Assert::null($event->getUser());
	}

	public function testNullIdentitySkipped(): void
	{
		$user = $this->makeUser(true, null);
		$integration = new SecurityIntegration($user, false);

		$integration->enrich();

		$event = $this->runProcessors();
		Assert::null($event->getUser());
	}

	public function testIdentityReadDeferredUntilEventProcessing(): void
	{
		// Core of the fix: enrich() must not touch $user eagerly;
		// the read must happen only when an event is being processed.
		$identity = new SimpleIdentity(7, [], []);
		$storage = new class ($identity) implements UserStorage {
			public int $getStateCalls = 0;

			public function __construct(private readonly IIdentity $identity) {}

			public function getState(): array
			{
				$this->getStateCalls++;
				return [true, $this->identity, null];
			}

			public function saveAuthentication(IIdentity $identity): void {}
			public function clearAuthentication(bool $clearIdentity): void {}
			public function setExpiration(?string $expire, bool $clearIdentity): void {}
		};
		$user = new User($storage);
		$integration = new SecurityIntegration($user, false);

		$integration->enrich();
		$callsAfterEnrich = $storage->getStateCalls;

		$this->runProcessors();
		Assert::true($storage->getStateCalls > 0);
		Assert::same(0, $callsAfterEnrich);
	}

	public function testErrorIsolation(): void
	{
		$throwingHub = new class extends Hub {
			public function __construct()
			{
				parent::__construct(null, new Scope());
			}

			public function configureScope(callable $callback): void
			{
				throw new \RuntimeException('Scope is broken');
			}
		};

		SentrySdk::setCurrentHub($throwingHub);

		$identity = new SimpleIdentity(1, [], []);
		$user = $this->makeUser(true, $identity);
		$integration = new SecurityIntegration($user, false);

		Assert::noError(static fn () => $integration->enrich());
	}

	private function runProcessors(): Event
	{
		$event = Event::createEvent();
		$result = $this->scope->applyToEvent($event);
		Assert::notNull($result);
		return $result;
	}

	private function makeUser(bool $isLoggedIn, ?IIdentity $identity): User
	{
		$storage = new class ($isLoggedIn, $identity) implements UserStorage {
			public function __construct(
				private readonly bool $authenticated,
				private readonly ?IIdentity $identity,
			) {
			}

			/** @return array{bool, ?IIdentity, ?int} */
			public function getState(): array
			{
				return [$this->authenticated, $this->identity, null];
			}

			public function saveAuthentication(IIdentity $identity): void {}
			public function clearAuthentication(bool $clearIdentity): void {}
			public function setExpiration(?string $expire, bool $clearIdentity): void {}
		};

		return new User($storage);
	}

}

(new SecurityIntegrationTest())->run();
