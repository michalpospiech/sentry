<?php
declare(strict_types=1);

namespace MichalPospiech\Sentry\Tests\Nette\Integration;

use Closure;
use MichalPospiech\Sentry\Nette\Integration\ApplicationIntegration;
use MichalPospiech\Sentry\Tests\Stub\RecordingTransport;
use Nette\Application\Application;
use Nette\Application\Request;
use Sentry\Breadcrumb;
use Sentry\SentrySdk;
use Sentry\State\Hub;
use Sentry\State\Scope;
use Tester\Assert;
use Tester\TestCase;

require __DIR__ . '/../../bootstrap.php';

class ApplicationIntegrationTest extends TestCase
{

	/** @var Hub */
	private Hub $hub;

	/** @var Scope */
	private Scope $scope;

	protected function setUp(): void
	{
		$this->scope = new Scope();

		// Hub stub that captures breadcrumbs directly on the scope,
		// bypassing the need for a real Sentry client.
		$scope = $this->scope;
		$this->hub = new class ($scope) extends Hub {
			private Scope $testScope;

			public function __construct(Scope $scope)
			{
				parent::__construct(null, $scope);
				$this->testScope = $scope;
			}

			public function addBreadcrumb(Breadcrumb $breadcrumb): bool
			{
				$this->testScope->addBreadcrumb($breadcrumb);
				return true;
			}
		};

		SentrySdk::setCurrentHub($this->hub);
	}

	public function testAddsBreadcrumb(): void
	{
		$integration = new ApplicationIntegration();
		$app = $this->makeApp();
		$request = new Request('Homepage', 'GET', ['action' => 'detail', 'id' => '42']);

		$integration($app, $request);

		$breadcrumbs = $this->getScopeBreadcrumbs();
		Assert::count(1, $breadcrumbs);

		$bc = $breadcrumbs[0];
		Assert::same('Homepage:detail', $bc->getMessage());
		Assert::same(Breadcrumb::LEVEL_INFO, $bc->getLevel());
		Assert::same(Breadcrumb::TYPE_NAVIGATION, $bc->getType());
		Assert::same('nette.presenter', $bc->getCategory());
	}

	public function testDefaultAction(): void
	{
		$integration = new ApplicationIntegration();
		$app = $this->makeApp();
		$request = new Request('Presenter', 'GET', []);

		$integration($app, $request);

		$breadcrumbs = $this->getScopeBreadcrumbs();
		Assert::count(1, $breadcrumbs);
		Assert::same('Presenter:default', $breadcrumbs[0]->getMessage());
	}

	public function testBreadcrumbData(): void
	{
		$integration = new ApplicationIntegration();
		$app = $this->makeApp();
		$request = new Request('Admin:Dashboard', 'GET', ['action' => 'list', 'page' => '2']);

		$integration($app, $request);

		$breadcrumbs = $this->getScopeBreadcrumbs();
		Assert::count(1, $breadcrumbs);

		$data = $breadcrumbs[0]->getMetadata();
		Assert::true(array_key_exists('presenter', $data));
		Assert::true(array_key_exists('action', $data));
		Assert::true(array_key_exists('params', $data));
		Assert::same('Admin:Dashboard', $data['presenter']);
		Assert::same('list', $data['action']);
	}

	public function testSensitiveParamsAreRedactedInSentEvent(): void
	{
		$transport = RecordingTransport::install();

		$integration = new ApplicationIntegration();
		$request = new Request('Sign', 'GET', [
			'action' => 'reset',
			'token' => 'reset-token-123',
			'id' => '42',
			'filter' => ['password' => 'hunter2', 'q' => 'shoes'],
		]);
		$integration($this->makeApp(), $request);

		\Sentry\captureMessage('boom');

		$breadcrumbs = $transport->lastEvent()?->getBreadcrumbs() ?? [];
		Assert::count(1, $breadcrumbs);

		$params = $breadcrumbs[0]->getMetadata()['params'];
		Assert::same('[Filtered]', $params['token']);
		Assert::same('42', $params['id']);
		Assert::same(['password' => '[Filtered]', 'q' => 'shoes'], $params['filter']);
	}

	public function testErrorIsolation(): void
	{
		// Hub that throws on addBreadcrumb - integration must not propagate exception
		$scope = $this->scope;
		$throwingHub = new class ($scope) extends Hub {
			public function __construct(Scope $scope)
			{
				parent::__construct(null, $scope);
			}

			public function addBreadcrumb(Breadcrumb $breadcrumb): bool
			{
				throw new \RuntimeException('Hub is broken');
			}
		};

		SentrySdk::setCurrentHub($throwingHub);

		$integration = new ApplicationIntegration();
		$app = $this->makeApp();
		$request = new Request('Homepage', 'GET', ['action' => 'default']);

		// Must not throw
		Assert::noError(static fn () => $integration($app, $request));
	}

	/** @return Breadcrumb[] */
	private function getScopeBreadcrumbs(): array
	{
		return Closure::bind(fn (): array => $this->breadcrumbs, $this->scope, Scope::class)();
	}

	private function makeApp(): Application
	{
		return new class extends Application {
			public function __construct()
			{
				// bypass constructor dependencies
			}
		};
	}

}

(new ApplicationIntegrationTest())->run();
