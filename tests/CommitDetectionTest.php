<?php
declare(strict_types=1);

namespace MichalPospiech\Sentry\Tests;

use MichalPospiech\Sentry\Bootstrap;
use MichalPospiech\Sentry\Config;
use Tester\Assert;
use Tester\TestCase;

require __DIR__ . '/bootstrap.php';

class CommitDetectionTest extends TestCase
{

	protected function setUp(): void
	{
		self::clearEnv();
		putenv('SENTRY_ENABLED=1');
		putenv('SENTRY_DSN=https://examplePublicKey@o0.ingest.sentry.io/0');
	}

	protected function tearDown(): void
	{
		self::clearEnv();
	}

	public function testReleaseFallsBackToGithubSha(): void
	{
		putenv('GITHUB_SHA=gh-sha-1');

		$options = Config::buildOptions();

		Assert::same('gh-sha-1', $options['release']);
	}

	public function testGithubShaHasLowestPriorityForRelease(): void
	{
		putenv('CI_COMMIT_SHA=gitlab-sha');
		putenv('GITHUB_SHA=gh-sha-2');

		$options = Config::buildOptions();

		Assert::same('gitlab-sha', $options['release']);
	}

	public function testGitCommitTagFallsBackToGithubSha(): void
	{
		putenv('GITHUB_SHA=gh-sha-3');

		Bootstrap::init(['async_flush' => false]);

		Assert::same('gh-sha-3', Bootstrap::getTags()['git.commit'] ?? null);
	}

	private static function clearEnv(): void
	{
		foreach (
			[
				'SENTRY_ENABLED',
				'SENTRY_DSN',
				'APP_VERSION',
				'SENTRY_RELEASE',
				'BITBUCKET_COMMIT',
				'GIT_COMMIT',
				'CI_COMMIT_SHA',
				'GITHUB_SHA',
			] as $name
		) {
			putenv($name);
		}
	}

}

(new CommitDetectionTest())->run();
