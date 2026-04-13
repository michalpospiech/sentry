<?php declare(strict_types = 1);

namespace eSportsCZ\Sentry\Nette72\Tracy;

use eSportsCZ\Sentry\Bootstrap;
use Nette\Utils\Html;
use Sentry\SentrySdk;
use Tracy\IBarPanel;
use function array_key_exists;
use function array_slice;
use function count;
use function date;
use function dirname;
use function file_get_contents;
use function implode;
use function is_array;
use function is_bool;
use function is_file;
use function is_float;
use function is_string;
use function json_decode;
use function mb_strlen;
use function mb_substr;
use function number_format;
use function parse_url;
use function str_replace;
use function ucfirst;
use const PHP_URL_HOST;
use const PHP_URL_PATH;

final class SentryPanel implements IBarPanel
{

	/** @var int */
	public static $maxDisplayedEvents = 50;

	/** @var array<string, mixed> */
	private $config;

	/**
	 * @param array<string, mixed> $config
	 */
	public function __construct(array $config)
	{
		$this->config = $config;
	}

	public function getTab(): ?string
	{
		$captureEnabled = $this->configBool('tracyCapturedEvents');
		$count = $captureEnabled ? count(Bootstrap::getCapturedEvents()) : 0;
		$color = $count > 0 ? '#e1567c' : '#362d59';

		$tab = Html::el('span')->title('Sentry');

		$tab->addHtml(
			Html::el('svg')
				->setAttribute('viewBox', '0 0 80 80')
				->setHtml('<path fill="' . $color . '" d="M79 72a7.3 7.3 0 0 0 0-7.5L46.4 8A7.2 '
					. '7.2 0 0 0 40 4.4 7.3 7.3 0 0 0 33.6 8L23.1 26.3l2.6 1.6a51.4 51.4 0 0 '
					. '1 18.9 18.9 50.4 50.4 0 0 1 6.8 22.7H44a44.3 44.3 0 0 0-5.8-19A43.8 '
					. '43.8 0 0 0 22 34.2l-2.7-1.5-9.8 17 2.6 1.6a24.9 24.9 0 0 1 12.1 '
					. '18.2h-17a1.2 1.2 0 0 1-1-.6 1.2 1.2 0 0 1 0-1.3l4.8-8a17.7 17.7 0 0 '
					. '0-5.4-3.2L1 64.6A7.3 7.3 0 0 0 1 72a7.3 7.3 0 0 0 6.4 3.7h23.2v-3.2a31.3 '
					. '31.3 0 0 0-4-15.3 31.3 31.3 0 0 0-8.7-9.6l3.7-6.4a38 38 0 0 1 11.3 '
					. '12.3 38.1 38.1 0 0 1 5.1 19v3h19.7v-3a57.5 57.5 0 0 0-7.8-28.8A57.5 '
					. '57.5 0 0 0 31.5 24l7.5-13a1.2 1.2 0 0 1 1-.6 1.2 1.2 0 0 1 1 .6l32.7 '
					. '56.5a1.2 1.2 0 0 1 0 1.2 1.1 1.1 0 0 1-1 .6H65v6.2h7.7a7.1 7.1 0 0 0 '
					. '6.3-3.7z"/>'),
		);

		$label = $captureEnabled ? ' Sentry (' . $count . ')' : ' Sentry';
		$tab->addHtml(
			Html::el('span')->class('tracy-label')->setText($label),
		);

		if (!Bootstrap::isInitialized()) {
			$tab->addHtml(
				Html::el('span')
					->style('color:#f44336;margin-left:2px;font-size:10px;vertical-align:super')
					->setHtml('&#x25CF;'),
			);
		}

		return (string) $tab;
	}

	public function getPanel(): ?string
	{
		$panel = Html::el();
		$panel->addHtml(Html::el('h1')->setText('Sentry'));

		$inner = Html::el('div')->class('tracy-inner');

		$inner->addHtml($this->buildConfigTable());
		$inner->addHtml($this->buildIntegrationsSection());

		if ($this->configBool('tracyCapturedEvents')) {
			$inner->addHtml($this->buildEventsSection());
		}

		$inner->addHtml($this->buildFooter());

		$panel->addHtml($inner);

		return (string) $panel;
	}

	private function buildConfigTable(): Html
	{
		$table = Html::el('table');

		// Status is always shown first
		$statusHtml = Bootstrap::isInitialized()
			? Html::el('span')->style('color:#4caf50')->setText('Initialized')
			: Html::el('span')->style('color:#f44336')->setText('Not initialized');
		$table->addHtml($this->buildRow('Status', $statusHtml));

		$fields = $this->config['tracyPanelFields'] ?? [];
		if (!is_array($fields)) {
			$fields = [];
		}

		foreach ($fields as $field) {
			$label = $this->fieldLabel($field);

			if ($field === 'dsn') {
				$table->addHtml($this->buildRow($label, $this->buildMaskedDsn($this->configValue('dsn'))));

				continue;
			}

			$value = $this->configValue($field);
			$table->addHtml($this->buildRow($label, Html::el()->setText($this->formatValue($value))));
		}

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
		$events = Bootstrap::getCapturedEvents();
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
		$value = array_key_exists($key, $this->config) ? $this->config[$key] : null;

		if ($value !== null) {
			return $value;
		}

		$sdkValue = $this->resolveFromSdk($key);
		if ($sdkValue !== null) {
			return $sdkValue;
		}

		// Fallback to runtime tags (service, project, stack, etc.)
		$tags = Bootstrap::getTags();

		return $tags[$key] ?? null;
	}

	/**
	 * @return mixed
	 */
	private function resolveFromSdk(string $key)
	{
		if (!Bootstrap::isInitialized()) {
			return null;
		}

		$client = SentrySdk::getCurrentHub()->getClient();
		if ($client === null) {
			return null;
		}

		$options = $client->getOptions();

		switch ($key) {
			case 'dsn':
				return $options->getDsn() !== null ? (string) $options->getDsn() : null;
			case 'environment':
				return $options->getEnvironment();
			case 'release':
				return $options->getRelease();
			case 'server_name':
				return $options->getServerName();
			case 'sample_rate':
				return $options->getSampleRate();
			case 'traces_sample_rate':
				return $options->getTracesSampleRate();
			case 'send_default_pii':
				return $options->shouldSendDefaultPii();
			case 'max_value_length':
				return $options->getMaxValueLength();
			case 'http_connect_timeout':
				return $options->getHttpConnectTimeout();
			case 'http_timeout':
				return $options->getHttpTimeout();
			default:
				return null;
		}
	}

	private function configBool(string $key): bool
	{
		return (bool) ($this->config[$key] ?? false);
	}

	private function fieldLabel(string $field): string
	{
		return ucfirst(str_replace('_', ' ', $field));
	}

	/**
	 * @param mixed $value
	 */
	private function formatValue($value): string
	{
		if ($value === null) {
			return '-';
		}

		if (is_bool($value)) {
			return $value ? 'true' : 'false';
		}

		if (is_float($value)) {
			return number_format($value, 2, '.', '');
		}

		if (is_array($value)) {
			return count($value) > 0 ? implode(', ', $value) : '-';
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

	private function buildFooter(): Html
	{
		$composerJson = dirname(__DIR__, 3) . '/composer.json';
		$footer = Html::el('p')->style('color:#999;font-size:11px;margin-top:10px');

		if (!is_file($composerJson)) {
			return $footer;
		}

		$data = json_decode((string) file_get_contents($composerJson), true);
		if (!is_array($data)) {
			return $footer;
		}

		$name = $data['name'] ?? 'esportscz/sentry';
		$footer->addHtml(
			Html::el('a')
				->href('https://packagist.org/packages/' . $name)
				->setAttribute('target', '_blank')
				->style('color:#999')
				->setText($name)
		);

		$authors = $data['authors'] ?? [];
		if (is_array($authors) && count($authors) > 0) {
			$author = $authors[0];
			$authorName = $author['name'] ?? null;
			$authorUrl = $author['homepage'] ?? null;

			if (is_string($authorName)) {
				$footer->addText(' by ');
				if (is_string($authorUrl)) {
					$footer->addHtml(
						Html::el('a')
							->href($authorUrl)
							->setAttribute('target', '_blank')
							->style('color:#999')
							->setText($authorName)
					);
				} else {
					$footer->addText($authorName);
				}
			}
		}

		return $footer;
	}

}
