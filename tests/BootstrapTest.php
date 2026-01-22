<?php
declare(strict_types=1);

use eSportsCZ\Sentry\Bootstrap;

require __DIR__ . '/bootstrap.php';

class BootstrapTest extends Tester\TestCase
{
	public function testInitWithoutDsn(): void
	{
		self::clearEnv();
		putenv('SENTRY_ENABLED=1');

		$hub = Bootstrap::init([
			'service' => 'test-service',
		]);

		Tester\Assert::null($hub);
	}

	public function testInitWithDsnAndHubAndTags(): void
	{
		self::clearEnv();
		putenv('SENTRY_ENABLED=1');
		putenv('SENTRY_DSN=https://examplePublicKey@o0.ingest.sentry.io/0');
		putenv('APP_ENV=test');
		putenv('BITBUCKET_COMMIT=commit123');

		$hub = Bootstrap::init([
			'service' => 'svc',
			'project' => 'proj',
			'stack' => 'php',
		]);

		Tester\Assert::notNull($hub);

		Bootstrap::tag('request_id', 'rid-1');

		$scope = Tester\Assert::with($hub, function () {
			$scope = $this->getScope();
			Tester\Assert::notNull($scope);

			return $scope;
		});

		Tester\Assert::with($scope, function () {
			Tester\Assert::same('svc', $this->tags['service'] ?? null);
			Tester\Assert::same('proj', $this->tags['project'] ?? null);
			Tester\Assert::same('php', $this->tags['stack'] ?? null);
			Tester\Assert::same('rid-1', $this->tags['request_id'] ?? null);
		});
	}

	private static function clearEnv(): void
	{
		putenv('SENTRY_ENABLED');
		putenv('SENTRY_DSN');
		putenv('APP_ENV');
		putenv('BITBUCKET_COMMIT');
	}
}

(new BootstrapTest())->run();
