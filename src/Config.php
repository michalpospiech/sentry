<?php declare(strict_types = 1);

namespace MichalPospiech\Sentry;

use Closure;
use Sentry\Event;
use Sentry\EventHint;
use Throwable;
use function array_key_exists;
use function array_merge;
use function count;
use function getenv;
use function in_array;
use function is_array;
use function is_callable;
use function is_float;
use function is_int;
use function is_string;
use function microtime;
use function strlen;
use function strtolower;
use function trim;
use const E_ALL;

final class Config
{

	/**
	 * @param array<string, mixed> $config
	 * @return array<string, mixed>
	 */
	public static function buildOptions(array $config = []): array
	{
		if (!self::isEnabled($config)) {
			return [];
		}

		$dsn = self::resolveDsn($config);
		if ($dsn === null) {
			return [];
		}

		$environment = (string) self::pick(
			$config,
			'environment',
			self::env('APP_ENV', self::env('SENTRY_ENVIRONMENT', 'production')),
		);

		$release = self::pick($config, 'release', self::detectRelease($config));

		$serverName = self::pick(
			$config,
			'server_name',
			self::env('HOSTNAME', self::env('SENTRY_SERVER_NAME', $_SERVER['SERVER_NAME'] ?? '')),
		);

		//sampling
		$sampleRate = self::pick(
			$config,
			'sample_rate',
			self::normalizeNullableFloat(self::envFloat('SENTRY_SAMPLE_RATE', 1.0)),
		);
		$tracesSampleRate = self::pick(
			$config,
			'traces_sample_rate',
			self::normalizeNullableFloat(self::envFloat('SENTRY_TRACES_SAMPLE_RATE')),
		);

		// privacy
		$sendDefaultPii = (bool) self::pick($config, 'send_default_pii', self::envBool('SENTRY_SEND_DEFAULT_PII'));

		// ignore exceptions
		$ignoreExceptions = self::mergeArrays([], (array) self::pick($config, 'ignore_exceptions', []));

		// Basic defaults
		$options = [
			'dsn' => $dsn,
			'environment' => $environment,
			'release' => $release,
			'server_name' => $serverName,

			// Helps debugging
			'attach_stacktrace' => true,

			// Error sampling (0..1)
			'sample_rate' => $sampleRate,

			// Tracing sampling (0..1)
			'traces_sample_rate' => $tracesSampleRate,

			// Privacy
			'send_default_pii' => $sendDefaultPii,

			// Errors
			'error_types' => E_ALL,
			'ignore_exceptions' => $ignoreExceptions,

			// Keep payload sizes sane
			'max_value_length' => (int) self::pick($config, 'max_value_length', 1024),

			// HTTP transport timeouts - short defaults so PHP workers do not stall
			// when Sentry/GlitchTip is slow, overloaded, or rate-limiting.
			// Connection timeout: how long to wait to open the TCP socket.
			// Request timeout: total time allowed from connect to last byte received.
			'http_connect_timeout' => (int) self::pick(
				$config,
				'http_connect_timeout',
				self::envInt('SENTRY_HTTP_CONNECT_TIMEOUT', 2),
			),
			'http_timeout' => (int) self::pick($config, 'http_timeout', self::envInt('SENTRY_HTTP_TIMEOUT', 5)),
		];

		// Optional: set "in_app_include" to your namespaces/paths for better grouping
		if (
			array_key_exists('in_app_include', $config)
			&& is_array($config['in_app_include'])
			&& count($config['in_app_include']) > 0
		) {
			$options['in_app_include'] = $config['in_app_include'];
		}

		// Allow raw override of any option if needed
		$rawOptions = array_key_exists('options', $config) && is_array($config['options']) ? $config['options'] : [];
		$options = array_merge($options, $rawOptions);

		// The package's filtering (drop_environments, redaction) always runs first; a before_send /
		// before_send_transaction from `options` is chained after it instead of replacing it.
		// A non-callable value is left for the SDK to reject.
		$filter = self::buildFilter($config, $environment);
		$recordEvents = (bool) self::pick($config, 'tracyPanel', false)
			&& (bool) self::pick($config, 'tracyCapturedEvents', true);

		foreach (['before_send' => $recordEvents, 'before_send_transaction' => false] as $key => $record) {
			$userCallback = $rawOptions[$key] ?? null;
			if (array_key_exists($key, $rawOptions) && !is_callable($userCallback)) {
				continue;
			}

			$options[$key] = self::chain($filter, is_callable($userCallback) ? $userCallback : null, $record);
		}

		return $options;
	}

	/**
	 * Whether Sentry is switched on (`enabled`, falling back to SENTRY_ENABLED, default true).
	 *
	 * @param array<string, mixed> $config
	 */
	public static function isEnabled(array $config): bool
	{
		return self::pick($config, 'enabled', self::envBool('SENTRY_ENABLED', true)) !== false;
	}

	/**
	 * The configured DSN (`dsn`, falling back to SENTRY_DSN), or null when it is missing or blank.
	 *
	 * @param array<string, mixed> $config
	 */
	public static function resolveDsn(array $config): string|null
	{
		$dsn = self::pick($config, 'dsn', self::env('SENTRY_DSN'));

		return is_string($dsn) && trim($dsn) !== '' ? trim($dsn) : null;
	}

	/**
	 * Drops events in `drop_environments` and redacts sensitive data (see Redactor).
	 *
	 * @param array<string, mixed> $config
	 * @return Closure(Event): (Event|null)
	 */
	private static function buildFilter(array $config, string $environment): Closure
	{
		$redactKeys = (array) self::pick($config, 'redact_keys', []);
		$redactor = new Redactor($redactKeys === [] ? Redactor::DefaultKeys : $redactKeys);

		$dropEnvironments = (array) self::pick($config, 'drop_environments', []);
		$drop = in_array($environment, $dropEnvironments, true);

		return static function (Event $event) use ($drop, $redactor): Event|null {
			if ($drop) {
				return null;
			}

			try {
				$redactor->redactEvent($event);
			} catch (Throwable) {
				// Never block event sending
			}

			return $event;
		};
	}

	/**
	 * @param Closure(Event): (Event|null) $filter
	 * @return Closure(Event, EventHint|null=): (Event|null)
	 */
	private static function chain(Closure $filter, callable|null $userCallback, bool $recordEvents): Closure
	{
		return static function (Event $event, EventHint|null $hint = null) use ($filter, $userCallback, $recordEvents): Event|null {
			$event = $filter($event);
			if ($event === null) {
				return null;
			}

			if ($userCallback !== null) {
				$event = $userCallback($event, $hint);
				if (!$event instanceof Event) {
					return null;
				}
			}

			// Recorded last, so the Tracy panel lists only events that are really sent.
			if ($recordEvents) {
				self::recordEvent($event);
			}

			return $event;
		};
	}

	private static function recordEvent(Event $event): void
	{
		try {
			$exceptions = $event->getExceptions();
			$message = (string) $event->getMessage();

			if ($message === '' && count($exceptions) > 0) {
				$type = $exceptions[0]->getType();
				$value = $exceptions[0]->getValue();
				$message = $type !== '' && $value !== '' ? $type . ': ' . $value : $type . $value;
			}

			Bootstrap::recordEvent([
				'type' => $message !== '' && count($exceptions) > 0 ? 'exception' : 'message',
				'value' => $message !== '' ? $message : 'unknown event',
				'level' => (string) ($event->getLevel() ?? 'error'),
				'time' => microtime(true),
			]);
		} catch (Throwable) {
			// Never block event sending
		}
	}

	/**
	 * @param array<string, mixed> $config
	 */
	private static function detectRelease(array $config): string|null
	{
		// prefer explicit config
		if (array_key_exists('release', $config) && $config['release']) {
			return $config['release'];
		}

		$candidates = [
			'APP_VERSION',
			'SENTRY_RELEASE',
			'BITBUCKET_COMMIT',
			'GIT_COMMIT',
			'CI_COMMIT_SHA',
			'GITHUB_SHA',
		];

		foreach ($candidates as $k) {
			$v = self::env($k);
			if (is_string($v) && strlen($v) > 0) {
				return $v;
			}
		}

		return null;
	}

	public static function normalizeNullableFloat(mixed $v): float
	{
		if (!is_float($v) && !is_int($v)) {
			return 0.0;
		}

		return (float) $v;
	}

	/**
	 * @param array<string, mixed> $config
	 */
	private static function pick(array $config, string $key, mixed $default): mixed
	{
		return array_key_exists($key, $config) ? $config[$key] : $default;
	}

	private static function env(string $key, mixed $default = null): mixed
	{
		$v = getenv($key);
		if ($v === false || trim($v) === '') {
			return $default;
		}

		return trim($v);
	}

	private static function envBool(string $key, bool $default = false): bool
	{
		$v = self::env($key);
		if ($v === null) {
			return $default;
		}

		$v = strtolower(trim((string) $v));

		return in_array($v, ['1', 'true', 'yes', 'on'], true);
	}

	private static function envFloat(string $key, float|null $default = null): float|null
	{
		$v = self::env($key);
		if ($v === null) {
			return $default;
		}

		return (float) $v;
	}

	private static function envInt(string $key, int|null $default = null): int|null
	{
		$v = self::env($key);
		if ($v === null) {
			return $default;
		}

		return (int) $v;
	}

	/**
	 * @param array<mixed> $a
	 * @param array<mixed> $b
	 * @return array<mixed>
	 */
	private static function mergeArrays(array $a, array $b): array
	{
		$out = $a;
		foreach ($b as $item) {
			if (!in_array($item, $out, true)) {
				$out[] = $item;
			}
		}

		return $out;
	}

}
