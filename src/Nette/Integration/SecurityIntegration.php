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

/**
 * Adds the logged-in Nette user to every event.
 *
 * SentryExtension calls enrich() while the container initializes, so the user context is attached in
 * every request, including those that never reach Nette\Application\Application (an API served by
 * middleware, for example). The user state is read only while an event is being processed.
 */
final class SecurityIntegration
{

	private bool $registered = false;

	public function __construct(
		private readonly User $user,
		private readonly bool $sendDefaultPii,
	)
	{
	}

	/**
	 * Registers the event processor on the current scope. Calling it again does nothing.
	 */
	public function enrich(): void
	{
		if ($this->registered) {
			return;
		}

		try {
			configureScope(function (Scope $scope): void {
				$scope->addEventProcessor(fn (Event $event): Event => $this->processEvent($event));
			});
			$this->registered = true;
		} catch (Throwable) {
			// Never block the application
		}
	}

	private function processEvent(Event $event): Event
	{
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
					: (method_exists($identity, 'getData') ? ($identity->getData()['email'] ?? null) : null);

				$userData['email'] = $email;
				$userData['roles'] = implode(', ', $identity->getRoles());
			}

			$userData = array_filter($userData, static fn (mixed $v): bool => $v !== null);

			$event->setUser(UserDataBag::createFromArray($userData));
		} catch (Throwable) {
			// Never block the event pipeline
		}

		return $event;
	}

}
