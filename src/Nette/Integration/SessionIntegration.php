<?php declare(strict_types = 1);

namespace MichalPospiech\Sentry\Nette\Integration;

use Nette\Http\Session;
use Sentry\Event;
use Sentry\State\Scope;
use Throwable;
use function hash;
use function Sentry\configureScope;
use function substr;

/**
 * Tags every event with `session_id`: a hash of the session ID, never the ID itself (the raw ID would
 * let anyone who can read the event take over the session).
 *
 * SentryExtension calls enrich() while the container initializes; the session is checked only while
 * an event is being processed, so requests outside Nette\Application\Application are covered too.
 */
final class SessionIntegration
{

	private bool $registered = false;

	public function __construct(private readonly Session $session)
	{
	}

	/**
	 * The value of the `session_id` tag for a session ID: the first 16 hex characters of its SHA-256.
	 */
	public static function hashId(string $sessionId): string
	{
		return substr(hash('sha256', $sessionId), 0, 16);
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
			if ($this->session->isStarted()) {
				$event->setTag('session_id', self::hashId($this->session->getId()));
			}
		} catch (Throwable) {
			// Never block the event pipeline
		}

		return $event;
	}

}
