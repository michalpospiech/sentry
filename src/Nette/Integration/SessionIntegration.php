<?php declare(strict_types = 1);

namespace MichalPospiech\Sentry\Nette\Integration;

use MichalPospiech\Sentry\Bootstrap;
use Nette\Http\Session;
use Throwable;

final readonly class SessionIntegration
{

	public function __construct(private Session $session)
	{
	}

	public function enrich(): void
	{
		try {
			if (!$this->session->isStarted()) {
				return;
			}

			Bootstrap::tag('session_id', $this->session->getId());
		} catch (Throwable) {
			// Never block the application
		}
	}

}
