<?php declare(strict_types = 1);

namespace eSportsCZ\Sentry\Nette\Integration;

use Nette\Application\Application;
use Nette\Application\Request;
use Sentry\Breadcrumb;
use Throwable;
use function Sentry\addBreadcrumb;

final class ApplicationIntegration
{

	public function __invoke(Application $application, Request $request): void
	{
		try {
			$presenterName = $request->getPresenterName();
			$params        = $request->getParameters();
			$action        = $params['action'] ?? 'default';

			addBreadcrumb(new Breadcrumb(
				Breadcrumb::LEVEL_INFO,
				Breadcrumb::TYPE_NAVIGATION,
				'nette.presenter',
				$presenterName . ':' . $action,
				['presenter' => $presenterName, 'action' => $action, 'params' => $params],
			));
		} catch (Throwable) {
			// Never block the application
		}
	}

}
