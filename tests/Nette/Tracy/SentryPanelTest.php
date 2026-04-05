<?php declare(strict_types=1);

namespace eSportsCZ\Sentry\Tests\Nette\Tracy;

use eSportsCZ\Sentry\Nette\Tracy\SentryLogger;
use eSportsCZ\Sentry\Nette\Tracy\SentryPanel;
use eSportsCZ\Sentry\Tests\Stub\RecordingHub;
use Sentry\SentrySdk;
use Sentry\State\HubInterface;
use Tester\Assert;
use Tester\TestCase;
use Tracy\ILogger;

require __DIR__ . '/../../bootstrap.php';

class SentryPanelTest extends TestCase
{

	private HubInterface $originalHub;

	protected function setUp(): void
	{
		$this->originalHub = SentrySdk::getCurrentHub();
	}

	protected function tearDown(): void
	{
		SentrySdk::setCurrentHub($this->originalHub);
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
		], $overrides);
	}

	public function testGetTabReturnsHtml(): void
	{
		$logger = new SentryLogger(true, [ILogger::ERROR]);
		$panel = new SentryPanel($this->createConfig(), $logger);

		$tab = $panel->getTab();
		Assert::type('string', $tab);
		Assert::contains('Sentry', $tab);
	}

	public function testGetTabShowsZeroWhenNoEvents(): void
	{
		$logger = new SentryLogger(true, [ILogger::ERROR]);
		$panel = new SentryPanel($this->createConfig(), $logger);

		$tab = $panel->getTab();
		Assert::contains('(0)', $tab);
	}

	public function testGetTabShowsEventCount(): void
	{
		SentrySdk::setCurrentHub(new RecordingHub());

		$logger = new SentryLogger(true, [ILogger::ERROR, ILogger::EXCEPTION]);
		$logger->log(new \RuntimeException('err1'), ILogger::EXCEPTION);
		$logger->log('err2', ILogger::ERROR);

		$panel = new SentryPanel($this->createConfig(), $logger);
		$tab = $panel->getTab();
		Assert::contains('(2)', $tab);
	}

	public function testGetPanelShowsConfigValues(): void
	{
		$logger = new SentryLogger(true, [ILogger::ERROR]);
		$panel = new SentryPanel($this->createConfig(), $logger);

		$html = $panel->getPanel();
		Assert::contains('production', $html);
		Assert::contains('v1.0.0', $html);
		Assert::contains('web-01', $html);
		Assert::contains('1', $html);
		Assert::contains('0.5', $html);
	}

	public function testGetPanelShowsNotInitialized(): void
	{
		$logger = new SentryLogger(true, [ILogger::ERROR]);
		$panel = new SentryPanel($this->createConfig(), $logger);

		$html = $panel->getPanel();
		Assert::contains('Not initialized', $html);
	}

	public function testDsnMasking(): void
	{
		$logger = new SentryLogger(true, [ILogger::ERROR]);
		$panel = new SentryPanel($this->createConfig([
			'dsn' => 'https://abc123@o123.ingest.sentry.io/456',
		]), $logger);

		$html = $panel->getPanel();
		Assert::notContains('abc123', $html);
		Assert::contains('o123.ingest.sentry.io/456', $html);
	}

	public function testDsnMaskingNotConfigured(): void
	{
		$logger = new SentryLogger(true, [ILogger::ERROR]);
		$panel = new SentryPanel($this->createConfig([
			'dsn' => null,
		]), $logger);

		$html = $panel->getPanel();
		Assert::contains('not configured', $html);
	}

	public function testGetPanelShowsIntegrations(): void
	{
		$logger = new SentryLogger(true, [ILogger::ERROR]);
		$panel = new SentryPanel($this->createConfig([
			'applicationIntegration' => true,
			'performanceMonitoring' => false,
		]), $logger);

		$html = $panel->getPanel();
		Assert::contains('Application', $html);
		Assert::contains('Performance', $html);
		Assert::contains('enabled', $html);
		Assert::contains('disabled', $html);
	}

	public function testEventTableLimit(): void
	{
		SentrySdk::setCurrentHub(new RecordingHub());

		$logger = new SentryLogger(true, [ILogger::ERROR]);
		for ($i = 0; $i < 60; $i++) {
			$logger->log('error ' . $i, ILogger::ERROR);
		}

		$panel = new SentryPanel($this->createConfig(), $logger);
		$html = $panel->getPanel();

		// Total count is shown in the heading
		Assert::contains('(60)', $html);
		// Hidden events info is shown
		Assert::contains('10 more events hidden', $html);
		// Last displayed event is #50 (error 49), event #51 (error 50) is hidden
		Assert::contains('error 49', $html);
		Assert::notContains('error 50', $html);
	}

	public function testNoEventsMessage(): void
	{
		$logger = new SentryLogger(true, [ILogger::ERROR]);
		$panel = new SentryPanel($this->createConfig(), $logger);

		$html = $panel->getPanel();
		Assert::contains('No events captured', $html);
	}

}

(new SentryPanelTest())->run();
