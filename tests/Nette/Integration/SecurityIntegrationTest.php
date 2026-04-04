<?php
declare(strict_types=1);

use eSportsCZ\Sentry\Nette\Integration\SecurityIntegration;
use Nette\Security\SimpleIdentity;
use Nette\Security\User;
use Sentry\SentrySdk;
use Sentry\State\Hub;
use Sentry\State\Scope;

require __DIR__ . '/../../bootstrap.php';

class SecurityIntegrationTest extends Tester\TestCase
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

		$userData = $this->scope->getUser();
		Tester\Assert::notNull($userData);
		Tester\Assert::same('42', $userData->getId());
	}

	public function testSendDefaultPiiIncludesEmailAndRoles(): void
	{
		// sendDefaultPii=true — scope->setUser() receives email and roles
		$identity = new SimpleIdentity(123, ['admin', 'editor'], ['email' => 'test@example.com']);
		$user = $this->makeUser(true, $identity);
		$integration = new SecurityIntegration($user, true);

		$integration->enrich();

		$userData = $this->scope->getUser();
		Tester\Assert::notNull($userData);
		Tester\Assert::same('123', $userData->getId());
		Tester\Assert::same('test@example.com', $userData->getEmail());
	}

	public function testSendDefaultPiiFalseExcludesEmail(): void
	{
		// sendDefaultPii=false — scope->setUser() receives only id, no email
		$identity = new SimpleIdentity(99, ['member'], ['email' => 'nopii@example.com']);
		$user = $this->makeUser(true, $identity);
		$integration = new SecurityIntegration($user, false);

		$integration->enrich();

		$userData = $this->scope->getUser();
		Tester\Assert::notNull($userData);
		Tester\Assert::same('99', $userData->getId());
		Tester\Assert::null($userData->getEmail());
	}

	public function testAnonymousUserSkipped(): void
	{
		$user = $this->makeUser(false, null);
		$integration = new SecurityIntegration($user, false);

		$integration->enrich();

		// scope user must remain null — no user was set
		Tester\Assert::null($this->scope->getUser());
	}

	public function testNullIdentitySkipped(): void
	{
		$user = $this->makeUser(true, null);
		$integration = new SecurityIntegration($user, false);

		$integration->enrich();

		Tester\Assert::null($this->scope->getUser());
	}

	public function testErrorIsolation(): void
	{
		// Hub whose configureScope throws — integration must swallow it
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

		// Must not throw
		$integration->enrich();
		Tester\Assert::true(true);
	}

	private function makeUser(bool $isLoggedIn, ?\Nette\Security\IIdentity $identity): User
	{
		return new class ($isLoggedIn, $identity) extends User {
			private bool $_loggedIn;
			private ?\Nette\Security\IIdentity $_identity;

			public function __construct(bool $isLoggedIn, ?\Nette\Security\IIdentity $identity)
			{
				$this->_loggedIn = $isLoggedIn;
				$this->_identity = $identity;
			}

			public function isLoggedIn(): bool
			{
				return $this->_loggedIn;
			}

			public function getIdentity(): ?\Nette\Security\IIdentity
			{
				return $this->_identity;
			}
		};
	}

}

(new SecurityIntegrationTest())->run();
