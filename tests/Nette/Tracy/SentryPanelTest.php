<?php declare(strict_types=1);

namespace MichalPospiech\Sentry\Tests\Nette\Tracy;

use MichalPospiech\Sentry\Bootstrap;
use MichalPospiech\Sentry\Nette\Tracy\SentryPanel;
use ReflectionProperty;
use Tester\Assert;
use Tester\TestCase;

require __DIR__ . '/../../bootstrap.php';

class SentryPanelTest extends TestCase
{

	protected function setUp(): void
	{
		// Reset Bootstrap::$capturedEvents before each test
		$ref = new ReflectionProperty(Bootstrap::class, 'capturedEvents');
		$ref->setValue(null, []);
	}

	/**
	 * @param array<string, mixed> $overrides
	 * @return array<string, mixed>
	 */
	private function createConfig(array $overrides = []): array
	{
		return array_merge([
			'dsn' => 'https://abc123@o123.ingest.sentry.io/456',
			'environment' => 'production',
			'release' => 'v1.0.0',
			'server_name' => 'web-01',
			'sample_rate' => 1.0,
			'traces_sample_rate' => 0.5,
			'applicationIntegration' => true,
			'securityIntegration' => true,
			'sessionIntegration' => true,
			'performanceMonitoring' => false,
			'tracyCapturedEvents' => true,
			'tracyPanelFields' => [
				'dsn', 'environment', 'release', 'server_name',
				'project', 'service', 'sample_rate', 'traces_sample_rate',
			],
		], $overrides);
	}

	private function recordEvents(int $count, string $prefix = 'error'): void
	{
		for ($i = 0; $i < $count; $i++) {
			Bootstrap::recordEvent([
				'type' => 'exception',
				'value' => $prefix . ' ' . $i,
				'level' => 'error',
				'time' => microtime(true),
			]);
		}
	}

	public function testGetTabReturnsHtml(): void
	{
		$panel = new SentryPanel($this->createConfig());

		$tab = $panel->getTab();
		Assert::type('string', $tab);
		Assert::contains('Sentry', $tab);
	}

	public function testGetTabShowsZeroWhenNoEvents(): void
	{
		$panel = new SentryPanel($this->createConfig());

		$tab = $panel->getTab();
		Assert::contains('(0)', $tab);
	}

	public function testGetTabShowsEventCount(): void
	{
		Bootstrap::recordEvent([
			'type' => 'exception',
			'value' => 'RuntimeException: err1',
			'level' => 'error',
			'time' => microtime(true),
		]);
		Bootstrap::recordEvent([
			'type' => 'message',
			'value' => 'err2',
			'level' => 'error',
			'time' => microtime(true),
		]);

		$panel = new SentryPanel($this->createConfig());
		$tab = $panel->getTab();
		Assert::contains('(2)', $tab);
	}

	public function testGetPanelShowsConfigValues(): void
	{
		$panel = new SentryPanel($this->createConfig());

		$html = $panel->getPanel();
		Assert::contains('production', $html);
		Assert::contains('v1.0.0', $html);
		Assert::contains('web-01', $html);
		Assert::contains('1', $html);
		Assert::contains('0.5', $html);
	}

	public function testGetPanelShowsNotInitialized(): void
	{
		$panel = new SentryPanel($this->createConfig());

		$html = $panel->getPanel();
		Assert::contains('Not initialized', $html);
	}

	public function testDsnMasking(): void
	{
		$panel = new SentryPanel($this->createConfig([
			'dsn' => 'https://abc123@o123.ingest.sentry.io/456',
		]));

		$html = $panel->getPanel();
		Assert::notContains('abc123', $html);
		Assert::contains('o123.ingest.sentry.io/456', $html);
	}

	public function testDsnMaskingNotConfigured(): void
	{
		$panel = new SentryPanel($this->createConfig([
			'dsn' => null,
		]));

		$html = $panel->getPanel();
		Assert::contains('not configured', $html);
	}

	public function testGetPanelShowsIntegrations(): void
	{
		$panel = new SentryPanel($this->createConfig([
			'applicationIntegration' => true,
			'performanceMonitoring' => false,
		]));

		$html = $panel->getPanel();
		Assert::contains('Application', $html);
		Assert::contains('Performance', $html);
		Assert::contains('enabled', $html);
		Assert::contains('disabled', $html);
	}

	public function testEventTableLimit(): void
	{
		$this->recordEvents(60);

		$panel = new SentryPanel($this->createConfig());
		$html = $panel->getPanel();

		Assert::contains('(60)', $html);
		Assert::contains('10 more events hidden', $html);
		Assert::contains('error 49', $html);
		Assert::notContains('error 50', $html);
	}

	public function testNoEventsMessage(): void
	{
		$panel = new SentryPanel($this->createConfig());

		$html = $panel->getPanel();
		Assert::contains('No events captured', $html);
	}

}

(new SentryPanelTest())->run();