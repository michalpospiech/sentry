<?php declare(strict_types = 1);

namespace eSportsCZ\Sentry\Nette72\Integration;

use Nette\Security\SimpleIdentity;
use Nette\Security\User;
use Sentry\State\Scope;
use Throwable;
use function array_filter;
use function implode;
use function method_exists;
use function Sentry\configureScope;

final class SecurityIntegration
{

	/** @var User */
	private $user;

	/** @var bool */
	private $sendDefaultPii;

	public function __construct(User $user, bool $sendDefaultPii)
	{
		$this->user = $user;
		$this->sendDefaultPii = $sendDefaultPii;
	}

	public function enrich(): void
	{
		try {
			if (!$this->user->isLoggedIn()) {
				return;
			}

			$identity = $this->user->getIdentity();
			if ($identity === null) {
				return;
			}

			$userData = [
				'id' => (string) $identity->getId(),
			];

			if ($this->sendDefaultPii) {
				$email = $identity instanceof SimpleIdentity
					? ($identity->getData()['email'] ?? null)
					: (method_exists($identity, 'getData') ? ($identity->getData()['email'] ?? null) : null);

				$userData['email'] = $email;
				$userData['roles'] = implode(', ', $identity->getRoles());
			}

			$userData = array_filter($userData, static function ($v) {
				return $v !== null;
			});

			configureScope(static function (Scope $scope) use ($userData): void {
				$scope->setUser($userData);
			});
		} catch (Throwable $e) {
			// Never block the application
		}
	}

}
