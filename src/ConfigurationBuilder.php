<?php declare(strict_types = 1);

namespace eSportsCZ\Sentry;

use Psr\Log\LoggerInterface;
use Sentry\Dsn;
use Sentry\HttpClient\HttpClientInterface;
use Sentry\Integration\IntegrationInterface;
use Sentry\Transport\TransportInterface;
use function array_filter;

final class ConfigurationBuilder
{

	/** @var bool|null */
	private $attachMetricCodeLocations;

	/** @var bool|null */
	private $attachStacktrace;

	/** @var callable|null */
	private $beforeBreadcrumb;

	/** @var callable|null */
	private $beforeSend;

	/** @var callable|null */
	private $beforeSendCheckIn;

	/** @var callable|null */
	private $beforeSendMetric;

	/** @var callable|null */
	private $beforeSendMetrics;

	/** @var callable|null */
	private $beforeSendLog;

	/** @var callable|null */
	private $beforeSendTransaction;

	/** @var bool|null */
	private $captureSilencedErrors;

	/** @var array<string, callable>|null */
	private $classSerializers;

	/** @var int|null */
	private $contextLines;

	/** @var bool|null */
	private $defaultIntegrations;

	/** @var string|bool|Dsn|null */
	private $dsn;

	/** @var bool|null */
	private $enableMetrics;

	/** @var bool|null */
	private $enableLogs;

	/** @var bool|null */
	private $enableTracing;

	/** @var string|null */
	private $environment;

	/** @var int|null */
	private $errorTypes;

	/** @var HttpClientInterface|null */
	private $httpClient;

	/** @var bool|null */
	private $httpCompression;

	/** @var int|float|null */
	private $httpConnectTimeout;

	/** @var string|null */
	private $httpProxy;

	/** @var string|null */
	private $httpProxyAuthentication;

	/** @var bool|null */
	private $httpSslNativeCa;

	/** @var bool|null */
	private $httpSslVerifyPeer;

	/** @var int|float|null */
	private $httpTimeout;

	/** @var bool|null */
	private $httpEnableCurlShareHandle;

	/** @var array<class-string>|null */
	private $ignoreExceptions;

	/** @var array<string>|null */
	private $ignoreTransactions;

	/** @var array<string>|null */
	private $inAppExclude;

	/** @var array<string>|null */
	private $inAppInclude;

	/** @var array<IntegrationInterface>|callable|null */
	private $integrations;

	/** @var LoggerInterface|null */
	private $logger;

	/** @var int|null */
	private $logFlushThreshold;

	/** @var int|null */
	private $metricFlushThreshold;

	/** @var int|null */
	private $maxBreadcrumbs;

	/** @var string|null */
	private $maxRequestBodySize;

	/** @var int|null */
	private $maxValueLength;

	/** @var int|null */
	private $orgId;

	/** @var array<string>|null */
	private $prefixes;

	/** @var int|float|null */
	private $profilesSampleRate;

	/** @var string|null */
	private $release;

	/** @var int|float|null */
	private $sampleRate;

	/** @var bool|null */
	private $sendDefaultPii;

	/** @var string|null */
	private $serverName;

	/** @var bool|string|null */
	private $spotlight;

	/** @var string|null */
	private $spotlightUrl;

	/** @var bool|null */
	private $strictTraceContinuation;

	/** @var bool|null */
	private $strictTracePropagation;

	/** @var array<string>|null */
	private $tags;

	/** @var array<string>|null */
	private $tracePropagationTargets;

	/** @var int|float|null */
	private $tracesSampleRate;

	/** @var callable|null */
	private $tracesSampler;

	/** @var TransportInterface|null */
	private $transport;

	private function __construct()
	{
		$this->attachMetricCodeLocations = null;
		$this->attachStacktrace = null;
		$this->beforeBreadcrumb = null;
		$this->beforeSend = null;
		$this->beforeSendCheckIn = null;
		$this->beforeSendMetric = null;
		$this->beforeSendMetrics = null;
		$this->beforeSendLog = null;
		$this->beforeSendTransaction = null;
		$this->captureSilencedErrors = null;
		$this->classSerializers = null;
		$this->contextLines = null;
		$this->defaultIntegrations = null;
		$this->dsn = null;
		$this->enableMetrics = null;
		$this->enableLogs = null;
		$this->enableTracing = null;
		$this->environment = null;
		$this->errorTypes = null;
		$this->httpClient = null;
		$this->httpCompression = null;
		$this->httpConnectTimeout = null;
		$this->httpProxy = null;
		$this->httpProxyAuthentication = null;
		$this->httpSslNativeCa = null;
		$this->httpSslVerifyPeer = null;
		$this->httpTimeout = null;
		$this->httpEnableCurlShareHandle = null;
		$this->ignoreExceptions = null;
		$this->ignoreTransactions = null;
		$this->inAppExclude = null;
		$this->inAppInclude = null;
		$this->integrations = null;
		$this->logger = null;
		$this->logFlushThreshold = null;
		$this->metricFlushThreshold = null;
		$this->maxBreadcrumbs = null;
		$this->maxRequestBodySize = null;
		$this->maxValueLength = null;
		$this->orgId = null;
		$this->prefixes = null;
		$this->profilesSampleRate = null;
		$this->release = null;
		$this->sampleRate = null;
		$this->sendDefaultPii = null;
		$this->serverName = null;
		$this->spotlight = null;
		$this->spotlightUrl = null;
		$this->strictTraceContinuation = null;
		$this->strictTracePropagation = null;
		$this->tags = null;
		$this->tracePropagationTargets = null;
		$this->tracesSampleRate = null;
		$this->tracesSampler = null;
		$this->transport = null;
	}

	public static function create(): self
	{
		return new self();
	}

	public function withAttachMetricCodeLocations(?bool $attachMetricCodeLocations): self
	{
		$this->attachMetricCodeLocations = $attachMetricCodeLocations;

		return $this;
	}

	public function withAttachStacktrace(?bool $attachStacktrace): self
	{
		$this->attachStacktrace = $attachStacktrace;

		return $this;
	}

	public function withBeforeBreadcrumb(?callable $beforeBreadcrumb): self
	{
		$this->beforeBreadcrumb = $beforeBreadcrumb;

		return $this;
	}

	public function withBeforeSend(?callable $beforeSend): self
	{
		$this->beforeSend = $beforeSend;

		return $this;
	}

	public function withBeforeSendCheckIn(?callable $beforeSendCheckIn): self
	{
		$this->beforeSendCheckIn = $beforeSendCheckIn;

		return $this;
	}

	public function withBeforeSendMetric(?callable $beforeSendMetric): self
	{
		$this->beforeSendMetric = $beforeSendMetric;

		return $this;
	}

	public function withBeforeSendMetrics(?callable $beforeSendMetrics): self
	{
		$this->beforeSendMetrics = $beforeSendMetrics;

		return $this;
	}

	public function withBeforeSendLog(?callable $beforeSendLog): self
	{
		$this->beforeSendLog = $beforeSendLog;

		return $this;
	}

	public function withBeforeSendTransaction(?callable $beforeSendTransaction): self
	{
		$this->beforeSendTransaction = $beforeSendTransaction;

		return $this;
	}

	public function withCaptureSilencedErrors(?bool $captureSilencedErrors): self
	{
		$this->captureSilencedErrors = $captureSilencedErrors;

		return $this;
	}

	/**
	 * @param array<string, callable>|null $classSerializers
	 */
	public function withClassSerializers(?array $classSerializers): self
	{
		$this->classSerializers = $classSerializers;

		return $this;
	}

	public function withContextLines(?int $contextLines): self
	{
		$this->contextLines = $contextLines;

		return $this;
	}

	public function withDefaultIntegrations(?bool $defaultIntegrations): self
	{
		$this->defaultIntegrations = $defaultIntegrations;

		return $this;
	}

	/**
	 * @param string|bool|Dsn|null $dsn
	 */
	public function withDsn($dsn): self
	{
		$this->dsn = $dsn;

		return $this;
	}

	public function withEnableMetrics(?bool $enableMetrics): self
	{
		$this->enableMetrics = $enableMetrics;

		return $this;
	}

	public function withEnableLogs(?bool $enableLogs): self
	{
		$this->enableLogs = $enableLogs;

		return $this;
	}

	public function withEnableTracing(?bool $enableTracing): self
	{
		$this->enableTracing = $enableTracing;

		return $this;
	}

	public function withEnvironment(?string $environment): self
	{
		$this->environment = $environment;

		return $this;
	}

	public function withErrorTypes(?int $errorTypes): self
	{
		$this->errorTypes = $errorTypes;

		return $this;
	}

	public function withHttpClient(?HttpClientInterface $httpClient): self
	{
		$this->httpClient = $httpClient;

		return $this;
	}

	public function withHttpCompression(?bool $httpCompression): self
	{
		$this->httpCompression = $httpCompression;

		return $this;
	}

	/**
	 * @param int|float|null $httpConnectTimeout
	 */
	public function withHttpConnectTimeout($httpConnectTimeout): self
	{
		$this->httpConnectTimeout = $httpConnectTimeout;

		return $this;
	}

	public function withHttpProxy(?string $httpProxy): self
	{
		$this->httpProxy = $httpProxy;

		return $this;
	}

	public function withHttpProxyAuthentication(?string $httpProxyAuthentication): self
	{
		$this->httpProxyAuthentication = $httpProxyAuthentication;

		return $this;
	}

	public function withHttpSslNativeCa(?bool $httpSslNativeCa): self
	{
		$this->httpSslNativeCa = $httpSslNativeCa;

		return $this;
	}

	public function withHttpSslVerifyPeer(?bool $httpSslVerifyPeer): self
	{
		$this->httpSslVerifyPeer = $httpSslVerifyPeer;

		return $this;
	}

	/**
	 * @param int|float|null $httpTimeout
	 */
	public function withHttpTimeout($httpTimeout): self
	{
		$this->httpTimeout = $httpTimeout;

		return $this;
	}

	public function withHttpEnableCurlShareHandle(?bool $httpEnableCurlShareHandle): self
	{
		$this->httpEnableCurlShareHandle = $httpEnableCurlShareHandle;

		return $this;
	}

	/**
	 * @param array<class-string>|null $ignoreExceptions
	 */
	public function withIgnoreExceptions(?array $ignoreExceptions): self
	{
		$this->ignoreExceptions = $ignoreExceptions;

		return $this;
	}

	/**
	 * @param array<string>|null $ignoreTransactions
	 */
	public function withIgnoreTransactions(?array $ignoreTransactions): self
	{
		$this->ignoreTransactions = $ignoreTransactions;

		return $this;
	}

	/**
	 * @param array<string>|null $inAppExclude
	 */
	public function withInAppExclude(?array $inAppExclude): self
	{
		$this->inAppExclude = $inAppExclude;

		return $this;
	}

	/**
	 * @param array<string>|null $inAppInclude
	 */
	public function withInAppInclude(?array $inAppInclude): self
	{
		$this->inAppInclude = $inAppInclude;

		return $this;
	}

	/**
	 * @param array<IntegrationInterface>|callable|null $integrations
	 */
	public function withIntegrations($integrations): self
	{
		$this->integrations = $integrations;

		return $this;
	}

	public function withLogger(?LoggerInterface $logger): self
	{
		$this->logger = $logger;

		return $this;
	}

	public function withLogFlushThreshold(?int $logFlushThreshold): self
	{
		$this->logFlushThreshold = $logFlushThreshold;

		return $this;
	}

	public function withMetricFlushThreshold(?int $metricFlushThreshold): self
	{
		$this->metricFlushThreshold = $metricFlushThreshold;

		return $this;
	}

	public function withMaxBreadcrumbs(?int $maxBreadcrumbs): self
	{
		$this->maxBreadcrumbs = $maxBreadcrumbs;

		return $this;
	}

	public function withMaxRequestBodySize(?string $maxRequestBodySize): self
	{
		$this->maxRequestBodySize = $maxRequestBodySize;

		return $this;
	}

	public function withMaxValueLength(?int $maxValueLength): self
	{
		$this->maxValueLength = $maxValueLength;

		return $this;
	}

	public function withOrgId(?int $orgId): self
	{
		$this->orgId = $orgId;

		return $this;
	}

	/**
	 * @param array<string>|null $prefixes
	 */
	public function withPrefixes(?array $prefixes): self
	{
		$this->prefixes = $prefixes;

		return $this;
	}

	/**
	 * @param int|float|null $profilesSampleRate
	 */
	public function withProfilesSampleRate($profilesSampleRate): self
	{
		$this->profilesSampleRate = $profilesSampleRate;

		return $this;
	}

	public function withRelease(?string $release): self
	{
		$this->release = $release;

		return $this;
	}

	/**
	 * @param int|float|null $sampleRate
	 */
	public function withSampleRate($sampleRate): self
	{
		$this->sampleRate = $sampleRate;

		return $this;
	}

	public function withSendDefaultPii(?bool $sendDefaultPii): self
	{
		$this->sendDefaultPii = $sendDefaultPii;

		return $this;
	}

	public function withServerName(?string $serverName): self
	{
		$this->serverName = $serverName;

		return $this;
	}

	/**
	 * @param bool|string|null $spotlight
	 */
	public function withSpotlight($spotlight): self
	{
		$this->spotlight = $spotlight;

		return $this;
	}

	public function withSpotlightUrl(?string $spotlightUrl): self
	{
		$this->spotlightUrl = $spotlightUrl;

		return $this;
	}

	public function withStrictTraceContinuation(?bool $strictTraceContinuation): self
	{
		$this->strictTraceContinuation = $strictTraceContinuation;

		return $this;
	}

	public function withStrictTracePropagation(?bool $strictTracePropagation): self
	{
		$this->strictTracePropagation = $strictTracePropagation;

		return $this;
	}

	/**
	 * @param array<string>|null $tags
	 */
	public function withTags(?array $tags): self
	{
		$this->tags = $tags;

		return $this;
	}

	/**
	 * @param array<string>|null $tracePropagationTargets
	 */
	public function withTracePropagationTargets(?array $tracePropagationTargets): self
	{
		$this->tracePropagationTargets = $tracePropagationTargets;

		return $this;
	}

	/**
	 * @param int|float|null $tracesSampleRate
	 */
	public function withTracesSampleRate($tracesSampleRate): self
	{
		$this->tracesSampleRate = $tracesSampleRate;

		return $this;
	}

	public function withTracesSampler(?callable $tracesSampler): self
	{
		$this->tracesSampler = $tracesSampler;

		return $this;
	}

	public function withTransport(?TransportInterface $transport): self
	{
		$this->transport = $transport;

		return $this;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function build(): array
	{
		return array_filter([
			'attach_metric_code_locations' => $this->attachMetricCodeLocations,
			'attach_stacktrace' => $this->attachStacktrace,
			'before_breadcrumb' => $this->beforeBreadcrumb,
			'before_send' => $this->beforeSend,
			'before_send_check_in' => $this->beforeSendCheckIn,
			'before_send_metric' => $this->beforeSendMetric,
			'before_send_metrics' => $this->beforeSendMetrics,
			'before_send_log' => $this->beforeSendLog,
			'before_send_transaction' => $this->beforeSendTransaction,
			'capture_silenced_errors' => $this->captureSilencedErrors,
			'class_serializers' => $this->classSerializers,
			'context_lines' => $this->contextLines,
			'default_integrations' => $this->defaultIntegrations,
			'dsn' => $this->dsn,
			'enable_metrics' => $this->enableMetrics,
			'enable_logs' => $this->enableLogs,
			'enable_tracing' => $this->enableTracing,
			'environment' => $this->environment,
			'error_types' => $this->errorTypes,
			'http_client' => $this->httpClient,
			'http_compression' => $this->httpCompression,
			'http_connect_timeout' => $this->httpConnectTimeout,
			'http_proxy' => $this->httpProxy,
			'http_proxy_authentication' => $this->httpProxyAuthentication,
			'http_ssl_native_ca' => $this->httpSslNativeCa,
			'http_ssl_verify_peer' => $this->httpSslVerifyPeer,
			'http_timeout' => $this->httpTimeout,
			'http_enable_curl_share_handle' => $this->httpEnableCurlShareHandle,
			'ignore_exceptions' => $this->ignoreExceptions,
			'ignore_transactions' => $this->ignoreTransactions,
			'in_app_exclude' => $this->inAppExclude,
			'in_app_include' => $this->inAppInclude,
			'integrations' => $this->integrations,
			'logger' => $this->logger,
			'log_flush_threshold' => $this->logFlushThreshold,
			'metric_flush_threshold' => $this->metricFlushThreshold,
			'max_breadcrumbs' => $this->maxBreadcrumbs,
			'max_request_body_size' => $this->maxRequestBodySize,
			'max_value_length' => $this->maxValueLength,
			'org_id' => $this->orgId,
			'prefixes' => $this->prefixes,
			'profiles_sample_rate' => $this->profilesSampleRate,
			'release' => $this->release,
			'sample_rate' => $this->sampleRate,
			'send_default_pii' => $this->sendDefaultPii,
			'server_name' => $this->serverName,
			'spotlight' => $this->spotlight,
			'spotlight_url' => $this->spotlightUrl,
			'strict_trace_continuation' => $this->strictTraceContinuation,
			'strict_trace_propagation' => $this->strictTracePropagation,
			'tags' => $this->tags,
			'trace_propagation_targets' => $this->tracePropagationTargets,
			'traces_sample_rate' => $this->tracesSampleRate,
			'traces_sampler' => $this->tracesSampler,
			'transport' => $this->transport,
		], static function ($value): bool {
			return $value !== null;
		});
	}

}
