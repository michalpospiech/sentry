<?php declare(strict_types = 1);

namespace eSportsCZ\Sentry;

use Closure;
use Throwable;
use function array_key_exists;
use function array_merge;
use function count;
use function getenv;
use function in_array;
use function is_array;
use function is_float;
use function is_int;
use function is_object;
use function is_string;
use function method_exists;
use function microtime;
use function str_replace;
use function strlen;
use function strtolower;
use function trim;
use function ucwords;
use const E_ALL;

final class Config
{

	/**
	 * @param array<string, mixed> $config
	 * @return array<string, mixed>
	 */
	public static function buildOptions(array $config = []): array
	{
		if (self::pick($config, 'enabled', self::envBool('SENTRY_ENABLED', true)) === false) {
			return [];
		}

		$dsn = self::pick($config, 'dsn', self::env('SENTRY_DSN'));
		if (!is_string($dsn) || strlen($dsn) === 0) {
			return [];
		}

		$environment = (string) self::pick(
			$config,
			'environment',
			self::env('APP_ENV', self::env('SENTRY_ENVIRONMENT', 'production'))
		);

		$release = self::pick($config, 'release', self::detectRelease($config));

		$serverName = self::pick(
			$config,
			'server_name',
			self::env('HOSTNAME', self::env('SENTRY_SERVER_NAME', $_SERVER['SERVER_NAME'] ?? ''))
		);

		//sampling
		$sampleRate = self::pick(
			$config,
			'sample_rate',
			self::normalizeNullableFloat(self::envFloat('SENTRY_SAMPLE_RATE', 1.0))
		);
		$tracesSampleRate = self::pick(
			$config,
			'traces_sample_rate',
			self::normalizeNullableFloat(self::envFloat('SENTRY_TRACES_SAMPLE_RATE'))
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
				self::envInt('SENTRY_HTTP_CONNECT_TIMEOUT', 2)
			),
			'http_timeout' => (int) self::pick($config, 'http_timeout', self::envInt('SENTRY_HTTP_TIMEOUT', 5)),

			// Hook to sanitize / drop events
			'before_send' => self::buildBeforeSend($config),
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
		if (array_key_exists('options', $config) && is_array($config['options']) && count($config['options']) > 0) {
			$options = array_merge($options, $config['options']);
		}

		return $options;
	}

	/**
	 * @param array<string, mixed> $config
	 */
	private static function buildBeforeSend(array $config): Closure
	{
		$redactKeys = (array) self::pick($config, 'redact_keys', [
			'password',
			'pass',
			'passwd',
			'secret',
			'token',
			'access_token',
			'refresh_token',
			'authorization',
			'api_key',
			'apiKey',
		]);

		$dropEnvironments = (array) self::pick($config, 'drop_environments', [
			// e.g. 'dev' if you want to disable in dev even with DSN set
		]);

		$recordEvents = (bool) self::pick($config, 'tracyPanel', false)
			&& (bool) self::pick($config, 'tracyCapturedEvents', true);

		return static function ($event) use ($redactKeys, $dropEnvironments, $config, $recordEvents) {
			// Drop by environment
			$env = self::pick($config, 'environment', self::env('APP_ENV', self::env('SENTRY_ENVIRONMENT', 'prod')));
			if (in_array((string) $env, $dropEnvironments, true)) {
				return null;
			}

			// Basic redaction in request data (best-effort; SDK structure can vary)
			// We keep this defensive to work across versions.
			try {
				if (is_object($event) && method_exists($event, 'getRequest') && method_exists($event, 'setRequest')) {
					$req = $event->getRequest();
					if (is_object($req)) {
						// Attempt to redact in data/query/cookies/headers if accessible
						foreach (['data', 'query_string', 'cookies', 'headers'] as $prop) {
							$getter = 'get' . self::studly($prop);
							$setter = 'set' . self::studly($prop);
							if (method_exists($req, $getter) && method_exists($req, $setter)) {
								$val = $req->$getter();
								$val = self::redactArray($val, $redactKeys);
								$req->$setter($val);
							}
						}

						$event->setRequest($req);
					}
				}
			} catch (Throwable $exception) {
				// ignore
			}

			// Record event for Tracy panel
			if ($recordEvents) {
				try {
					$message = '';
					if (is_object($event) && method_exists($event, 'getMessage')) {
						$message = (string) $event->getMessage();
					}

					if ($message === '' && is_object($event) && method_exists($event, 'getExceptions')) {
						$exceptions = $event->getExceptions();
						if (is_array($exceptions) && count($exceptions) > 0) {
							$first = $exceptions[0];
							$type = is_object($first) && method_exists($first, 'getType') ? $first->getType() : '';
							$val = is_object($first) && method_exists($first, 'getValue') ? $first->getValue() : '';
							$message = ($type !== '' && $val !== '') ? $type . ': ' . $val : $type . $val;
						}
					}

					$level = 'error';
					if (is_object($event) && method_exists($event, 'getLevel')) {
						$eventLevel = $event->getLevel();
						if ($eventLevel !== null) {
							$level = (string) $eventLevel;
						}
					}

					Bootstrap::recordEvent([
						'type' => $message !== '' && is_object($event) && method_exists(
							$event,
							'getExceptions'
						) && count(
							$event->getExceptions()
						) > 0 ? 'exception' : 'message',
						'value' => $message !== '' ? $message : 'unknown event',
						'level' => $level,
						'time' => microtime(true),
					]);
				} catch (Throwable $e) {
					// Never block event sending
				}
			}

			return $event;
		};
	}

	/**
	 * @param mixed $value
	 * @param array<string> $keys
	 * @return array|mixed
	 */
	private static function redactArray($value, array $keys)
	{
		if (!is_array($value)) {
			return $value;
		}

		$lowerKeys = [];
		foreach ($keys as $k) {
			$lowerKeys[strtolower($k)] = true;
		}

		foreach ($value as $k => $v) {
			$lk = strtolower((string) $k);
			if (isset($lowerKeys[$lk])) {
				$value[$k] = '[Filtered]';

				continue;
			}

			if (is_array($v)) {
				$value[$k] = self::redactArray($v, $keys);
			}
		}

		return $value;
	}

	/**
	 * @param array<string, mixed> $config
	 */
	private static function detectRelease(array $config): ?string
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
		];

		foreach ($candidates as $k) {
			$v = self::env($k);
			if (is_string($v) && strlen($v) > 0) {
				return $v;
			}
		}

		return null;
	}

	/**
	 * @param mixed $v
	 */
	public static function normalizeNullableFloat($v): float
	{
		if (!is_float($v) && !is_int($v)) {
			return 0.0;
		}

		return (float) $v;
	}

	private static function studly(string $s): string
	{
		$s = str_replace('_', ' ', $s);
		$s = ucwords($s);

		return str_replace(' ', '', $s);
	}

	/**
	 * @param array<string, mixed> $config
	 * @param mixed $default
	 * @return mixed
	 */
	private static function pick(array $config, string $key, $default)
	{
		return array_key_exists($key, $config) ? $config[$key] : $default;
	}

	/**
	 * @param mixed $default
	 * @return mixed
	 */
	private static function env(string $key, $default = null)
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

	private static function envFloat(string $key, ?float $default = null): ?float
	{
		$v = self::env($key);
		if ($v === null) {
			return $default;
		}

		return (float) $v;
	}

	private static function envInt(string $key, ?int $default = null): ?int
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
