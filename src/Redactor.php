<?php declare(strict_types = 1);

namespace MichalPospiech\Sentry;

use Sentry\Breadcrumb;
use Sentry\Event;
use function array_map;
use function explode;
use function implode;
use function is_array;
use function is_string;
use function json_decode;
use function preg_replace;
use function str_contains;
use function strtolower;
use function urldecode;

/**
 * Replaces sensitive values in an event with [Filtered] before it leaves the process.
 *
 * Covers the request (body, headers, cookies, query string and the query part of the URL),
 * extra data, contexts and breadcrumb data (including the query part of a "url" value).
 * Keys are matched case-insensitively.
 */
final class Redactor
{

	public const Filtered = '[Filtered]';

	/** Keys redacted when `redact_keys` is not configured (or is an empty list). */
	public const DefaultKeys = [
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
	];

	/** Request headers that are always redacted, whatever `redact_keys` contains. */
	public const SensitiveHeaders = [
		'authorization',
		'cookie',
		'set-cookie',
		'x-api-token',
		'x-api-key',
		'proxy-authorization',
	];

	/** @var array<string, true> lower-cased keys */
	private array $keys = [];

	/** @var array<string, true> lower-cased header names */
	private array $headers = [];

	/**
	 * @param array<mixed> $keys
	 */
	public function __construct(array $keys)
	{
		foreach ($keys as $key) {
			if (is_string($key) && $key !== '') {
				$this->keys[strtolower($key)] = true;
			}
		}

		$this->headers = $this->keys;
		foreach (self::SensitiveHeaders as $header) {
			$this->headers[$header] = true;
		}
	}

	public function redactEvent(Event $event): void
	{
		$request = $event->getRequest();
		if ($request !== []) {
			$event->setRequest($this->redactRequest($request));
		}

		$extra = $event->getExtra();
		if ($extra !== []) {
			$event->setExtra($this->redactArray($extra));
		}

		foreach ($event->getContexts() as $name => $context) {
			$event->setContext($name, $this->redactArray($context));
		}

		$breadcrumbs = $event->getBreadcrumbs();
		if ($breadcrumbs !== []) {
			$event->setBreadcrumb(
				array_map(
					fn (Breadcrumb $breadcrumb): Breadcrumb => $this->redactBreadcrumb($breadcrumb),
					$breadcrumbs,
				),
			);
		}
	}

	public function redactBreadcrumb(Breadcrumb $breadcrumb): Breadcrumb
	{
		$metadata = $breadcrumb->getMetadata();
		if ($metadata === []) {
			return $breadcrumb;
		}

		$redacted = $this->redactArray($metadata);
		if (isset($redacted['url']) && is_string($redacted['url'])) {
			$redacted['url'] = $this->redactUrl($redacted['url']);
		}

		if ($redacted === $metadata) {
			return $breadcrumb;
		}

		return new Breadcrumb(
			$breadcrumb->getLevel(),
			$breadcrumb->getType(),
			$breadcrumb->getCategory(),
			$breadcrumb->getMessage(),
			$redacted,
			$breadcrumb->getTimestamp(),
		);
	}

	/**
	 * @param array<string, mixed> $request
	 * @return array<string, mixed>
	 */
	public function redactRequest(array $request): array
	{
		if (isset($request['data'])) {
			$request['data'] = $this->redactBody($request['data']);
		}

		if (isset($request['headers']) && is_array($request['headers'])) {
			foreach ($request['headers'] as $name => $value) {
				if (isset($this->headers[strtolower((string) $name)])) {
					$request['headers'][$name] = self::filter($value);
				}
			}
		}

		if (isset($request['cookies'])) {
			// Cookie values are session IDs, remember-me tokens and the like; keep only the names.
			$request['cookies'] = is_array($request['cookies'])
				? array_map(static fn (mixed $value): string => self::Filtered, $request['cookies'])
				: self::Filtered;
		}

		if (isset($request['query_string'])) {
			$request['query_string'] = is_array($request['query_string'])
				? $this->redactArray($request['query_string'])
				: (is_string($request['query_string'])
					? $this->redactQuery($request['query_string'])
					: $request['query_string']);
		}

		if (isset($request['url']) && is_string($request['url'])) {
			$request['url'] = $this->redactUrl($request['url']);
		}

		return $request;
	}

	/**
	 * @template TKey of array-key
	 * @param array<TKey, mixed> $values
	 * @return array<TKey, mixed>
	 */
	public function redactArray(array $values): array
	{
		foreach ($values as $key => $value) {
			if (is_string($key) && isset($this->keys[strtolower($key)])) {
				$values[$key] = self::Filtered;
			} elseif (is_array($value)) {
				$values[$key] = $this->redactArray($value);
			}
		}

		return $values;
	}

	/**
	 * Redacts values of matching keys in a query string ("a=1&token=x" -> "a=1&token=[Filtered]").
	 * Keys are compared URL-decoded and without a trailing "[...]" (token[]=x matches "token").
	 */
	public function redactQuery(string $query): string
	{
		if ($query === '' || $this->keys === []) {
			return $query;
		}

		$pairs = explode('&', $query);
		foreach ($pairs as $i => $pair) {
			if (!str_contains($pair, '=')) {
				continue;
			}

			[$name] = explode('=', $pair, 2);
			$normalized = strtolower((string) preg_replace('~\[.*$~', '', urldecode($name)));
			if (isset($this->keys[$normalized])) {
				$pairs[$i] = $name . '=' . self::Filtered;
			}
		}

		return implode('&', $pairs);
	}

	public function redactUrl(string $url): string
	{
		if (!str_contains($url, '?')) {
			return $url;
		}

		[$base, $rest] = explode('?', $url, 2);
		$fragment = null;
		if (str_contains($rest, '#')) {
			[$rest, $fragment] = explode('#', $rest, 2);
		}

		return $base . '?' . $this->redactQuery($rest) . ($fragment !== null ? '#' . $fragment : '');
	}

	private function redactBody(mixed $body): mixed
	{
		if (is_array($body)) {
			return $this->redactArray($body);
		}

		if (!is_string($body)) {
			return $body;
		}

		// A raw body the SDK did not decode: JSON, or form data in a query-string format.
		$decoded = json_decode($body, true);
		if (is_array($decoded)) {
			return $this->redactArray($decoded);
		}

		return $this->redactQuery($body);
	}

	/**
	 * Header values come as a list of strings; keep that shape.
	 */
	private static function filter(mixed $value): mixed
	{
		return is_array($value)
			? array_map(static fn (mixed $item): string => self::Filtered, $value)
			: self::Filtered;
	}

}
