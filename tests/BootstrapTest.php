<?php
declare(strict_types=1);

namespace MichalPospiech\Sentry\Tests;

use MichalPospiech\Sentry\Bootstrap;
use Tester\Assert;
use Tester\TestCase;

require __DIR__ . '/bootstrap.php';

class BootstrapTest extends TestCase
{
	public function testInitWithoutDsn(): void
	{
		self::clearEnv();
		putenv('SENTRY_ENABLED=1');

		$hub = Bootstrap::init([
			'service' => 'test-service',
		]);

		Assert::null($hub);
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

		Assert::notNull($hub);

		Bootstrap::tag('request_id', 'rid-1');

		$scope = Assert::with($hub, function () {
			$scope = $this->getScope();
			Assert::notNull($scope);

			return $scope;
		});

		Assert::with($scope, function () {
			Assert::same('svc', $this->tags['service'] ?? null);
			Assert::same('proj', $this->tags['project'] ?? null);
			Assert::same('php', $this->tags['stack'] ?? null);
			Assert::same('rid-1', $this->tags['request_id'] ?? null);
		});
	}

	private static function clearEnv(): void
	{
		putenv('SENTRY_ENABLED');
		putenv('SENTRY_DSN');
		putenv('APP_ENV');
		putenv('BITBUCKET_COMMIT');
		putenv('GIT_COMMIT');
		putenv('CI_COMMIT_SHA');
		putenv('GITHUB_SHA');
	}
}

(new BootstrapTest())->run();
