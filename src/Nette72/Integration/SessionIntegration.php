<?php declare(strict_types = 1);

namespace eSportsCZ\Sentry\Nette72\Integration;

use eSportsCZ\Sentry\Bootstrap;
use Nette\Http\Session;
use Throwable;

final class SessionIntegration
{

	/** @var Session */
	private $session;

	public function __construct(Session $session)
	{
		$this->session = $session;
	}

	public function enrich(): void
	{
		try {
			if (!$this->session->isStarted()) {
				return;
			}

			Bootstrap::tag('session_id', $this->session->getId());
		} catch (Throwable $e) {
			// Never block the application
		}
	}

}
