<?php declare(strict_types = 1);

namespace MichalPospiech\Sentry;

use Sentry;
use Throwable;
use function array_key_exists;
use function call_user_func;
use function count;
use function explode;
use function function_exists;
use function getenv;
use function ini_get;
use function is_callable;
use function is_string;
use function register_shutdown_function;
use function strlen;
use function strpos;
use function strtolower;
use function trim;
use const PHP_SAPI;
use const PHP_VERSION;

final class Bootstrap
{

	private static bool $initialized = false;

	/** @var list<array{type: string, value: string, level: string, time: float}> */
	private static array $capturedEvents = [];

	/** @var array<string, string> */
	private static array $tags = [];

	public static function isInitialized(): bool
	{
		return self::$initialized;
	}

	/**
	 * @return list<array{type: string, value: string, level: string, time: float}>
	 */
	public static function getCapturedEvents(): array
	{
		return self::$capturedEvents;
	}

	/**
	 * @param array{type: string, value: string, level: string, time: float} $event
	 */
	public static function recordEvent(array $event): void
	{
		self::$capturedEvents[] = $event;
	}

	/**
	 * @return array<string, string>
	 */
	public static function getTags(): array
	{
		return self::$tags;
	}

	/**
	 * @param array<string, mixed> $config
	 */
	public static function init(array $config = []): Sentry\State\HubInterface|null
	{
		if (self::$initialized) {
			return Sentry\SentrySdk::getCurrentHub();
		}

		$options = Config::buildOptions($config);
		if (
			count($options) === 0
			|| !array_key_exists('dsn', $options)
			|| !is_string($options['dsn'])
			|| strlen(
				trim($options['dsn']),
			) === 0
		) {
			return null;
		}

		Sentry\init($options);
		self::$initialized = true;

		self::configureScope(static function (Sentry\State\Scope $scope) use ($config, $options): void {
			if (self::validateTag($config, 'service')) {
				self::$tags['service'] = $config['service'];
				$scope->setTag('service', $config['service']);
			}

			if (self::validateTag($config, 'project')) {
				self::$tags['project'] = $config['project'];
				$scope->setTag('project', $config['project']);
			}

			if (self::validateTag($config, 'stack')) {
				self::$tags['stack'] = $config['stack'];
				$scope->setTag('stack', $config['stack']);
			}

			self::$tags['php.version'] = PHP_VERSION;
			$scope->setTag('php.version', PHP_VERSION);
			self::$tags['sapi'] = PHP_SAPI;
			$scope->setTag('sapi', PHP_SAPI);

			$logUrl = !array_key_exists('log_url', $config) || $config['log_url'] !== false;
			if ($logUrl) {
				$trustProxy = array_key_exists(
					'trust_proxy_headers',
					$config,
				) && $config['trust_proxy_headers'] === true;
				$requestUrl = self::resolveRequestUrl($trustProxy);
				if ($requestUrl !== null) {
					self::$tags['url'] = $requestUrl;
					$scope->setTag('url', $requestUrl);
				}
			}

			$gitCommit = self::resolveGitCommit();
			if ($gitCommit !== null) {
				self::$tags['git.commit'] = $gitCommit;
				$scope->setTag('git.commit', $gitCommit);
			}

			$memoryLimit = ini_get('memory_limit');
			if (is_string($memoryLimit) && strlen($memoryLimit) > 0) {
				self::$tags['php.memory_limit'] = $memoryLimit;
				$scope->setTag('php.memory_limit', $memoryLimit);
			}

			if (is_string($options['environment'] ?? null) && strlen(trim($options['environment'])) > 0) {
				self::$tags['environment'] = $options['environment'];
				$scope->setTag('environment', $options['environment']);
			}

			if (is_string($options['release'] ?? null) && strlen(trim($options['release'])) > 0) {
				self::$tags['release'] = $options['release'];
				$scope->setTag('release', $options['release']);
			}

			if (is_string($options['server_name'] ?? null) && strlen(trim($options['server_name'])) > 0) {
				self::$tags['server_name'] = $options['server_name'];
				$scope->setTag('server_name', $options['server_name']);
			}

			if (array_key_exists('context_provider', $config) && is_callable($config['context_provider'])) {
				try {
					call_user_func($config['context_provider'], $scope);
				} catch (Throwable) {
					// Never block error reporting due to context
				}
			}
		});

		if (!array_key_exists('async_flush', $config) || $config['async_flush'] === true) {
			$flushTimeout = array_key_exists('flush_timeout', $config) ? (int) $config['flush_timeout'] : 2;
			register_shutdown_function(static function () use ($flushTimeout): void {
				if (function_exists('fastcgi_finish_request')) {
					fastcgi_finish_request();
				}

				self::flush($flushTimeout);
			});
		}

		return Sentry\SentrySdk::getCurrentHub();
	}

	/**
	 * @param callable $cb function(Scope $scope): void
	 */
	public static function configureScope(callable $cb): void
	{
		if (!self::$initialized) {
			return;
		}

		Sentry\configureScope($cb);
	}

	/**
	 * @param array<string, string> $user ['id' => '123', 'email' => 'a@b.com', ...]
	 */
	public static function setUser(array $user): void
	{
		self::configureScope(static function (Sentry\State\Scope $scope) use ($user): void {
			$scope->setUser($user);
		});
	}

	public static function setService(string $service): void
	{
		self::tag('service', $service);
	}

	public static function tag(string $key, string $value): void
	{
		self::$tags[$key] = $value;
		self::configureScope(static function (Sentry\State\Scope $scope) use ($key, $value): void {
			$scope->setTag($key, $value);
		});
	}

	/**
	 * @param array<string, mixed> $config
	 */
	public static function validateTag(array $config, string $key, string $type = 'string'): bool
	{
		switch ($type) {
			case 'string':
				return array_key_exists($key, $config) && is_string($config[$key]) && strlen(trim($config[$key])) > 0;
			default:
				return false;
		}
	}

	private static function resolveRequestUrl(bool $trustProxy = false): string|null
	{
		// In CLI, REQUEST_URI is absent, so the null-check below returns null naturally.
		if ($trustProxy) {
			$proto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? null;
			$scheme = (is_string($proto) && strtolower(trim($proto)) === 'https') ? 'https' : 'http';
			$host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? null;
		} else {
			$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
			$host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? null;
		}

		$uri = $_SERVER['REQUEST_URI'] ?? null;

		if (!is_string($host) || strlen(trim($host)) === 0 || !is_string($uri)) {
			return null;
		}

		// X-Forwarded-Host may contain multiple hosts (comma-separated); take the first
		if ($trustProxy && strpos($host, ',') !== false) {
			$host = trim(explode(',', $host)[0]);
		}

		return $scheme . '://' . trim($host) . $uri;
	}

	private static function resolveGitCommit(): string|null
	{
		foreach (['BITBUCKET_COMMIT', 'GIT_COMMIT', 'CI_COMMIT_SHA', 'GITHUB_SHA'] as $var) {
			$v = getenv($var);
			if (is_string($v) && strlen(trim($v)) > 0) {
				return trim($v);
			}
		}

		return null;
	}

	public static function flush(int $timeoutSeconds = 2): void
	{
		if (!self::$initialized) {
			return;
		}

		$hub = Sentry\SentrySdk::getCurrentHub();
		$client = $hub->getClient();

		if ($client instanceof Sentry\ClientInterface) {
			$client->flush($timeoutSeconds);
		}
	}

}
