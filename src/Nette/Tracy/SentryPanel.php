<?php declare(strict_types = 1);

namespace eSportsCZ\Sentry\Nette\Tracy;

use eSportsCZ\Sentry\Bootstrap;
use Nette\Utils\Html;
use Tracy\IBarPanel;
use function array_key_exists;
use function array_slice;
use function count;
use function date;
use function is_string;
use function mb_strlen;
use function mb_substr;
use function parse_url;
use const PHP_URL_HOST;
use const PHP_URL_PATH;

final class SentryPanel implements IBarPanel
{

	public static int $maxDisplayedEvents = 50;

	/**
	 * @param array<string, mixed> $config
	 */
	public function __construct(
		private readonly array $config,
		private readonly SentryLogger $sentryLogger,
	)
	{
	}

	public function getTab(): ?string
	{
		$count = count($this->sentryLogger->getCapturedEvents());
		$color = $count > 0 ? '#e1567c' : '#362d59';

		$tab = Html::el('span')->title('Sentry');

		$tab->addHtml(
			Html::el('svg')
				->setAttribute('viewBox', '0 0 72 66')
				->setAttribute('width', '16')
				->setAttribute('height', '14')
				->style('vertical-align:-2px')
				->setHtml('<path fill="' . $color . '" d="M29 2.26a3.68 3.68 0 0 0-6.38 0L1.22 '
					. '40.94a3.68 3.68 0 0 0 0 3.68 3.68 3.68 0 0 0 3.19 1.84h8.94a3.68 '
					. '3.68 0 0 1-.01-2.48 42.06 42.06 0 0 1 22.87-22.87 3.68 3.68 0 0 1 '
					. '2.48.01v-8.94a3.68 3.68 0 0 0-1.84-3.19 3.68 3.68 0 0 0-3.68 0L29 '
					. '2.26zM45.3 26.8a30.04 30.04 0 0 0-18.5 18.5h7.68a22.36 22.36 0 0 1 '
					. '10.82-10.82V26.8zM55.3 38.5a10.35 10.35 0 0 0-5 5h5v-5zM59.66 '
					. '46.46h7a3.68 3.68 0 0 0 3.19-5.52L55.3 16.68l-3.19 5.52 11.55 '
					. '20.08a3.68 3.68 0 0 1-3.19 1.84h-.81a3.68 3.68 0 0 1 0 2.34z"/>'),
		);

		$tab->addHtml(
			Html::el('span')->class('tracy-label')->setText(' Sentry (' . $count . ')'),
		);

		return (string) $tab;
	}

	public function getPanel(): ?string
	{
		$panel = Html::el();
		$panel->addHtml(Html::el('h1')->setText('Sentry'));

		$inner = Html::el('div')->class('tracy-inner');

		$inner->addHtml($this->buildConfigTable());
		$inner->addHtml($this->buildIntegrationsSection());
		$inner->addHtml($this->buildEventsSection());

		$panel->addHtml($inner);

		return (string) $panel;
	}

	private function buildConfigTable(): Html
	{
		$table = Html::el('table');

		$statusHtml = Bootstrap::isInitialized()
			? Html::el('span')->style('color:#4caf50')->setText('Initialized')
			: Html::el('span')->style('color:#f44336')->setText('Not initialized');

		$table->addHtml($this->buildRow('Status', $statusHtml));
		$table->addHtml($this->buildRow('DSN', $this->buildMaskedDsn($this->configValue('dsn'))));
		$table->addHtml($this->buildRow('Environment', Html::el()->setText($this->configValue('environment') ?? '-')));
		$table->addHtml($this->buildRow('Release', Html::el()->setText($this->configValue('release') ?? '-')));
		$table->addHtml($this->buildRow('Server name', Html::el()->setText($this->configValue('server_name') ?? '-')));
		$table->addHtml($this->buildRow('Sample rate', Html::el()->setText($this->formatRate('sample_rate'))));
		$table->addHtml(
			$this->buildRow('Traces sample rate', Html::el()->setText($this->formatRate('traces_sample_rate')))
		);

		return $table;
	}

	private function buildIntegrationsSection(): Html
	{
		$section = Html::el();
		$section->addHtml(Html::el('h2')->setText('Integrations'));

		$table = Html::el('table');
		$table->addHtml($this->buildIntegrationRow('Application', $this->configBool('applicationIntegration')));
		$table->addHtml($this->buildIntegrationRow('Security', $this->configBool('securityIntegration')));
		$table->addHtml($this->buildIntegrationRow('Session', $this->configBool('sessionIntegration')));
		$table->addHtml($this->buildIntegrationRow('Performance', $this->configBool('performanceMonitoring')));

		$section->addHtml($table);

		return $section;
	}

	private function buildEventsSection(): Html
	{
		$events = $this->sentryLogger->getCapturedEvents();
		$totalCount = count($events);

		$section = Html::el();
		$section->addHtml(Html::el('h2')->setText('Captured Events (' . $totalCount . ')'));

		if ($totalCount === 0) {
			$section->addHtml(
				Html::el('p')->addHtml(Html::el('em')->setText('No events captured during this request.'))
			);

			return $section;
		}

		$displayed = array_slice($events, 0, self::$maxDisplayedEvents);

		$table = Html::el('table');

		$header = Html::el('tr');
		$header->addHtml(Html::el('th')->setText('#'));
		$header->addHtml(Html::el('th')->setText('Type'));
		$header->addHtml(Html::el('th')->setText('Level'));
		$header->addHtml(Html::el('th')->setText('Message'));
		$header->addHtml(Html::el('th')->setText('Time'));
		$table->addHtml($header);

		foreach ($displayed as $i => $event) {
			$row = Html::el('tr');
			$row->addHtml(Html::el('td')->setText((string) ($i + 1)));
			$row->addHtml(Html::el('td')->setText($event['type']));
			$row->addHtml(Html::el('td')->setText($event['level']));
			$row->addHtml(Html::el('td')->setText($this->truncate($event['value'], 120)));
			$row->addHtml(Html::el('td')->setText(date('H:i:s', (int) $event['time'])));
			$table->addHtml($row);
		}

		$section->addHtml($table);

		$hidden = $totalCount - count($displayed);
		if ($hidden > 0) {
			$section->addHtml(
				Html::el('p')->addHtml(
					Html::el('em')->setText('... and ' . $hidden . ' more events hidden.'),
				),
			);
		}

		return $section;
	}

	private function buildRow(string $label, Html $value): Html
	{
		$row = Html::el('tr');
		$row->addHtml(Html::el('th')->setText($label));
		$row->addHtml(Html::el('td')->addHtml($value));

		return $row;
	}

	private function buildIntegrationRow(string $name, bool $enabled): Html
	{
		$row = Html::el('tr');
		$row->addHtml(Html::el('td')->setText($name));

		$indicator = $enabled
			? Html::el('span')->style('color:#4caf50')->setHtml('&#x25CF; enabled')
			: Html::el('span')->style('color:#999')->setHtml('&#x25CF; disabled');

		$row->addHtml(Html::el('td')->addHtml($indicator));

		return $row;
	}

	private function buildMaskedDsn(?string $dsn): Html
	{
		if ($dsn === null || $dsn === '') {
			return Html::el('em')->setText('not configured');
		}

		$host = parse_url($dsn, PHP_URL_HOST);
		$path = parse_url($dsn, PHP_URL_PATH);

		if (!is_string($host)) {
			return Html::el('em')->setText('invalid DSN');
		}

		return Html::el()->setText('***@' . $host . ($path ?? ''));
	}

	/**
	 * @return mixed
	 */
	private function configValue(string $key)
	{
		return array_key_exists($key, $this->config) ? $this->config[$key] : null;
	}

	private function configBool(string $key): bool
	{
		return (bool) ($this->config[$key] ?? false);
	}

	private function formatRate(string $key): string
	{
		$value = $this->configValue($key);
		if ($value === null) {
			return '-';
		}

		return (string) $value;
	}

	private function truncate(string $value, int $maxLength): string
	{
		if (mb_strlen($value) <= $maxLength) {
			return $value;
		}

		return mb_substr($value, 0, $maxLength) . '...';
	}

}
