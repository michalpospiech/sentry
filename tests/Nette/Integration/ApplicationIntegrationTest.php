<?php
declare(strict_types=1);

use eSportsCZ\Sentry\Nette\Integration\ApplicationIntegration;
use Nette\Application\Application;
use Nette\Application\Request;
use Sentry\Breadcrumb;
use Sentry\SentrySdk;
use Sentry\State\Hub;
use Sentry\State\Scope;

require __DIR__ . '/../../bootstrap.php';

class ApplicationIntegrationTest extends Tester\TestCase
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
		Tester\Assert::count(1, $breadcrumbs);

		$bc = $breadcrumbs[0];
		Tester\Assert::same('Homepage:detail', $bc->getMessage());
		Tester\Assert::same(Breadcrumb::LEVEL_INFO, $bc->getLevel());
		Tester\Assert::same(Breadcrumb::TYPE_NAVIGATION, $bc->getType());
		Tester\Assert::same('nette.presenter', $bc->getCategory());
	}

	public function testDefaultAction(): void
	{
		$integration = new ApplicationIntegration();
		$app = $this->makeApp();
		$request = new Request('Presenter', 'GET', []);

		$integration($app, $request);

		$breadcrumbs = $this->getScopeBreadcrumbs();
		Tester\Assert::count(1, $breadcrumbs);
		Tester\Assert::same('Presenter:default', $breadcrumbs[0]->getMessage());
	}

	public function testBreadcrumbData(): void
	{
		$integration = new ApplicationIntegration();
		$app = $this->makeApp();
		$request = new Request('Admin:Dashboard', 'GET', ['action' => 'list', 'page' => '2']);

		$integration($app, $request);

		$breadcrumbs = $this->getScopeBreadcrumbs();
		Tester\Assert::count(1, $breadcrumbs);

		$data = $breadcrumbs[0]->getMetadata();
		Tester\Assert::true(array_key_exists('presenter', $data));
		Tester\Assert::true(array_key_exists('action', $data));
		Tester\Assert::true(array_key_exists('params', $data));
		Tester\Assert::same('Admin:Dashboard', $data['presenter']);
		Tester\Assert::same('list', $data['action']);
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
		$integration($app, $request);
		Tester\Assert::true(true);
	}

	/** @return Breadcrumb[] */
	private function getScopeBreadcrumbs(): array
	{
		return Tester\Assert::with($this->scope, function (): array {
			return $this->breadcrumbs;
		});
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
