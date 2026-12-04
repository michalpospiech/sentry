<?php
declare(strict_types=1);

namespace MichalPospiech\Sentry\Tests;

use Closure;
use MichalPospiech\Sentry\Bootstrap;
use ReflectionProperty;
use Sentry\State\Hub;
use Sentry\State\Scope;
use Tester\Assert;
use Tester\TestCase;

require __DIR__ . '/bootstrap.php';

class RequestUrlTest extends TestCase
{

	/** @var array<string, mixed> */
	private $originalServer;

	protected function setUp(): void
	{
		$this->originalServer = $_SERVER;
		$this->resetBootstrap();
		putenv('SENTRY_ENABLED=1');
		putenv('SENTRY_DSN=https://examplePublicKey@o0.ingest.sentry.io/0');
	}

	protected function tearDown(): void
	{
		$_SERVER = $this->originalServer;
		$this->resetBootstrap();
		putenv('SENTRY_ENABLED');
		putenv('SENTRY_DSN');
	}

	private function resetBootstrap(): void
	{
		$prop = new ReflectionProperty(Bootstrap::class, 'initialized');
		$prop->setAccessible(true);
		$prop->setValue(null, false);
	}

	/**
	 * @param array<string, mixed> $config
	 */
	private function getUrlTag(array $config = []): ?string
	{
		$hub = Bootstrap::init(array_merge(['async_flush' => false], $config));
		Assert::notNull($hub);

		$scope = Closure::bind(fn (): Scope => $this->getScope(), $hub, Hub::class)();
		$tags = Closure::bind(fn (): array => $this->tags, $scope, Scope::class)();

		return $tags['url'] ?? null;
	}

	// ----- No URL cases -----

	public function testUrlTagAbsentWhenRequestUriMissing(): void
	{
		unset($_SERVER['REQUEST_URI'], $_SERVER['HTTP_HOST'], $_SERVER['SERVER_NAME'], $_SERVER['HTTPS']);

		Assert::null($this->getUrlTag());
	}

	public function testUrlTagAbsentWhenHostMissing(): void
	{
		$_SERVER['REQUEST_URI'] = '/page';
		unset($_SERVER['HTTP_HOST'], $_SERVER['SERVER_NAME'], $_SERVER['HTTPS']);

		Assert::null($this->getUrlTag());
	}

	// ----- HTTP / HTTPS scheme detection (no proxy) -----

	public function testPlainHttpUrl(): void
	{
		$_SERVER['REQUEST_URI'] = '/some/path';
		$_SERVER['HTTP_HOST'] = 'example.com';
		unset($_SERVER['HTTPS']);

		Assert::same('http://example.com/some/path', $this->getUrlTag());
	}

	public function testHttpsViaHttpsOn(): void
	{
		$_SERVER['REQUEST_URI'] = '/page';
		$_SERVER['HTTP_HOST'] = 'secure.example.com';
		$_SERVER['HTTPS'] = 'on';

		Assert::same('https://secure.example.com/page', $this->getUrlTag());
	}

	public function testHttpsViaHttps1(): void
	{
		$_SERVER['REQUEST_URI'] = '/page';
		$_SERVER['HTTP_HOST'] = 'secure.example.com';
		$_SERVER['HTTPS'] = '1';

		Assert::same('https://secure.example.com/page', $this->getUrlTag());
	}

	public function testHttpsOffIsHttp(): void
	{
		$_SERVER['REQUEST_URI'] = '/page';
		$_SERVER['HTTP_HOST'] = 'example.com';
		$_SERVER['HTTPS'] = 'off';

		Assert::same('http://example.com/page', $this->getUrlTag());
	}

	// ----- Query string -----

	public function testQueryStringStripped(): void
	{
		$_SERVER['REQUEST_URI'] = '/search?q=foo&page=2';
		$_SERVER['HTTP_HOST'] = 'example.com';
		unset($_SERVER['HTTPS']);

		// Tags are not redacted, so the query string (reset tokens, auth=...) must not reach them.
		Assert::same('http://example.com/search', $this->getUrlTag());
	}

	public function testQueryStringWithTokenAndFragmentStripped(): void
	{
		$_SERVER['REQUEST_URI'] = '/password/reset?token=secret-123#form';
		$_SERVER['HTTP_HOST'] = 'example.com';
		unset($_SERVER['HTTPS']);

		Assert::same('http://example.com/password/reset', $this->getUrlTag());
	}

	public function testUriWithoutPathKeepsOnlyHost(): void
	{
		$_SERVER['REQUEST_URI'] = '?token=secret-123';
		$_SERVER['HTTP_HOST'] = 'example.com';
		unset($_SERVER['HTTPS']);

		Assert::same('http://example.com', $this->getUrlTag());
	}

	// ----- Host fallback -----

	public function testFallsBackToServerName(): void
	{
		$_SERVER['REQUEST_URI'] = '/page';
		$_SERVER['SERVER_NAME'] = 'fallback.example.com';
		unset($_SERVER['HTTP_HOST'], $_SERVER['HTTPS']);

		Assert::same('http://fallback.example.com/page', $this->getUrlTag());
	}

	// ----- trust_proxy_headers -----

	public function testProxyHeadersIgnoredByDefault(): void
	{
		$_SERVER['REQUEST_URI'] = '/page';
		$_SERVER['HTTP_HOST'] = 'internal.host';
		$_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
		$_SERVER['HTTP_X_FORWARDED_HOST'] = 'spoofed.host.com';
		unset($_SERVER['HTTPS']);

		Assert::same('http://internal.host/page', $this->getUrlTag());
	}

	public function testTrustProxyUsesForwardedProtoAndHost(): void
	{
		$_SERVER['REQUEST_URI'] = '/page';
		$_SERVER['HTTP_HOST'] = 'internal.host';
		$_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
		$_SERVER['HTTP_X_FORWARDED_HOST'] = 'public.example.com';
		unset($_SERVER['HTTPS']);

		Assert::same('https://public.example.com/page', $this->getUrlTag(['trust_proxy_headers' => true]));
	}

	public function testTrustProxyHttpScheme(): void
	{
		$_SERVER['REQUEST_URI'] = '/page';
		$_SERVER['HTTP_HOST'] = 'internal.host';
		$_SERVER['HTTP_X_FORWARDED_PROTO'] = 'http';
		$_SERVER['HTTP_X_FORWARDED_HOST'] = 'public.example.com';
		unset($_SERVER['HTTPS']);

		Assert::same('http://public.example.com/page', $this->getUrlTag(['trust_proxy_headers' => true]));
	}

	public function testTrustProxyMultipleForwardedHostsTakesFirst(): void
	{
		$_SERVER['REQUEST_URI'] = '/page';
		$_SERVER['HTTP_HOST'] = 'internal.host';
		$_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
		$_SERVER['HTTP_X_FORWARDED_HOST'] = 'public.example.com, second.proxy.com';
		unset($_SERVER['HTTPS']);

		Assert::same('https://public.example.com/page', $this->getUrlTag(['trust_proxy_headers' => true]));
	}

	public function testTrustProxyFallsBackToHttpHostWhenNoForwardedHost(): void
	{
		$_SERVER['REQUEST_URI'] = '/page';
		$_SERVER['HTTP_HOST'] = 'real.example.com';
		$_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
		unset($_SERVER['HTTPS'], $_SERVER['HTTP_X_FORWARDED_HOST']);

		Assert::same('https://real.example.com/page', $this->getUrlTag(['trust_proxy_headers' => true]));
	}

	// ----- log_url -----

	public function testUrlTagEnabledByDefault(): void
	{
		$_SERVER['REQUEST_URI'] = '/page';
		$_SERVER['HTTP_HOST'] = 'example.com';
		unset($_SERVER['HTTPS']);

		Assert::notNull($this->getUrlTag());
	}

	public function testUrlTagDisabledViaLogUrl(): void
	{
		$_SERVER['REQUEST_URI'] = '/page';
		$_SERVER['HTTP_HOST'] = 'example.com';
		unset($_SERVER['HTTPS']);

		Assert::null($this->getUrlTag(['log_url' => false]));
	}

}

(new RequestUrlTest())->run();
