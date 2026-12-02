<?php declare(strict_types = 1);

namespace MichalPospiech\Sentry\Nette\Integration;

use Nette\Security\SimpleIdentity;
use Nette\Security\User;
use Sentry\Event;
use Sentry\State\Scope;
use Sentry\UserDataBag;
use Throwable;
use function array_filter;
use function implode;
use function method_exists;
use function Sentry\configureScope;

final readonly class SecurityIntegration
{

	public function __construct(
		private User $user,
		private bool $sendDefaultPii,
	)
	{
	}

	public function enrich(): void
	{
		try {
			configureScope(function (Scope $scope): void {
				$scope->addEventProcessor(function (Event $event): Event {
					try {
						if (!$this->user->isLoggedIn()) {
							return $event;
						}

						$identity = $this->user->getIdentity();
						if ($identity === null) {
							return $event;
						}

						$userData = [
							'id' => (string) $identity->getId(),
						];

						if ($this->sendDefaultPii) {
							$email = $identity instanceof SimpleIdentity
								? ($identity->getData()['email'] ?? null)
								: (method_exists(
									$identity,
									'getData',
								) ? ($identity->getData()['email'] ?? null) : null);

							$userData['email'] = $email;
							$userData['roles'] = implode(', ', $identity->getRoles());
						}

						$userData = array_filter($userData, static fn (mixed $v): bool => $v !== null);

						$event->setUser(UserDataBag::createFromArray($userData));
					} catch (Throwable) {
						// Never block the event pipeline
					}

					return $event;
				});
			});
		} catch (Throwable) {
			// Never block the application
		}
	}

}
