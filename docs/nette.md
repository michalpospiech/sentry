# Nette Integration

> Requires PHP `^8.2` and `nette/di ^3.2`.

The `SentryExtension` is a Nette DI compiler extension that wires `Bootstrap::init()` into the DI container lifecycle, registers the Tracy bridge, and optionally enables Application, Security, Session, and Performance Monitoring integrations.

---

## Installation

```sh
composer require michalpospiech/sentry
```

The Nette integration depends on `nette/di` and `tracy/tracy`. Additional integrations require the following packages (install only what your project uses):

| Package             | Required for                                     |
|---------------------|--------------------------------------------------|
| `nette/di ^3.2`     | Extension registration (required)                |
| `tracy/tracy`       | Tracy bridge (SentryLogger + MultiLogger)        |
| `nette/application` | Application integration + Performance monitoring |
| `nette/security`    | Security integration (user context)              |
| `nette/http`        | Session integration + Performance monitoring     |

---

## Extension Registration

Register the extension in your `config.neon`:

```neon
extensions:
    sentry: MichalPospiech\Sentry\Nette\SentryExtension

sentry:
    dsn: %env.SENTRY_DSN%
    service: my-service
    project: my-project
    stack: php
```

`Bootstrap::init()` is called automatically during container initialization - no PHP bootstrap code is needed.

---

## Configuration

All keys are optional. Keys set to `null` (or omitted) fall back to environment variables via `Config::buildOptions()`.

```neon
sentry:
    # Core
    enabled: true                    # fallback: SENTRY_ENABLED (default: true)
    dsn: %env.SENTRY_DSN%            # fallback: SENTRY_DSN
    require_dsn: false               # true: throw when enabled without a DSN
    environment: production          # fallback: APP_ENV / SENTRY_ENVIRONMENT
    release: null                    # fallback: APP_VERSION / BITBUCKET_COMMIT / GIT_COMMIT / CI_COMMIT_SHA / GITHUB_SHA
    server_name: null                # fallback: HOSTNAME / SENTRY_SERVER_NAME

    # Identification tags (strongly recommended)
    service: my-service
    project: my-project
    stack: php

    # Sampling
    sample_rate: 1.0                 # fallback: SENTRY_SAMPLE_RATE
    traces_sample_rate: null         # fallback: SENTRY_TRACES_SAMPLE_RATE - omit to disable tracing

    # Privacy
    send_default_pii: false          # fallback: SENTRY_SEND_DEFAULT_PII

    # Transport
    http_connect_timeout: 2          # fallback: SENTRY_HTTP_CONNECT_TIMEOUT
    http_timeout: 5                  # fallback: SENTRY_HTTP_TIMEOUT
    async_flush: false               # only useful with a buffering transport
    flush_timeout: 2

    # Filtering
    ignore_exceptions:
    redact_keys:
    drop_environments:
    	- dev

    # Payload
    max_value_length: 1024
    in_app_include:

    # Raw SDK options escape hatch
    options:
    	server_name: my-server

    # Tracy bridge
    captureMessages: true
    captureLevels:
    	- warning
    	- error
    	- exception
    	- critical
    autowireLogger: true

    # Integrations
    applicationIntegration: true
    securityIntegration: true
    sessionIntegration: true
    performanceMonitoring: false

    # Tracy Bar Panel
    tracyPanel: true
    tracyCapturedEvents: true
    tracyPanelFields:
    	- dsn
    	- environment
    	- release
    	- server_name
    	- project
    	- service
    	- sample_rate
    	- traces_sample_rate
```

---

## Tracy Bridge

The extension automatically registers a `SentryLogger` and replaces Tracy's default logger with a `MultiLogger` that forwards log events to both Tracy (file-based logging) and Sentry.

### How it works

- `SentryLogger` implements `Tracy\ILogger` and forwards log events to Sentry.
- `MultiLogger` wraps the original Tracy logger and `SentryLogger`. Both receive every log call. The original Tracy logger's file path is returned as the result.
- `MultiLogger` is also the service autowired for `Tracy\ILogger`, so classes that take a logger through DI report to Sentry as well - see [Logger autowiring](#logger-autowiring).
- Exceptions (`Throwable`) are captured via `captureException`. Other messages are captured via `captureMessage` (only when `captureMessages: true`).
- The Tracy-to-Sentry severity mapping is:

| Tracy level | Sentry severity |
|-------------|-----------------|
| `debug`     | `debug`         |
| `info`      | `info`          |
| `warning`   | `warning`       |
| `error`     | `error`         |
| `exception` | `fatal`         |
| `critical`  | `fatal`         |

### Configuring the Tracy bridge

Capture only errors and exceptions (skip warnings and informational messages):

```neon
sentry:
    dsn: %env.SENTRY_DSN%
    captureMessages: false
    captureLevels:
    	- error
    	- exception
    	- critical
```

Disable message capture entirely (only exceptions forwarded):

```neon
sentry:
    dsn: %env.SENTRY_DSN%
    captureMessages: false
```

### Logger autowiring

`Debugger::setLogger()` only redirects Tracy's static entry point - `Debugger::log()` and Tracy's own
error handlers. It does not change what the DI container hands to a class that asks for a logger.

Tracy's DI extension registers its logger service as a `Debugger::getLogger()` factory and the
generated `initialize()` materializes it *before* this extension redirects the static entry point, so
that service is pinned to the plain file logger for the whole request. Without intervention, every
class injecting `Tracy\ILogger` by type - a Nette error presenter, an Apitte error decorator, any
service that logs through DI - would write to disk only and never reach Sentry.

The extension therefore autowires `MultiLogger` for `Tracy\ILogger` and drops autowiring from
Tracy's own logger service. Nothing is lost: the original logger keeps its own service name
(`tracy.logger`), stays injectable by name, and `MultiLogger` still chains to it, so file logging is
unaffected.

Turn it off when the application deliberately autowires a different `Tracy\ILogger` implementation:

```neon
sentry:
    dsn: %env.SENTRY_DSN%
    autowireLogger: false
```

With `autowireLogger: false`, only `Debugger::log()` and Tracy's error handlers reach Sentry;
anything injecting `Tracy\ILogger` does not.

---

## Tracy Bar Panel

The extension registers a Tracy Bar panel that shows Sentry status, configuration, and captured events at a glance. The panel is enabled by default.

### What it shows

- **Status** (always visible) - whether Sentry SDK is initialized
- **Configurable fields** - DSN (masked), environment, release, server name, project, service, sample rates, and more
- **Integrations** - which integrations are enabled/disabled
- **Captured events** - exceptions and messages sent to Sentry during the current request
- **Footer** - package name and author from `composer.json`

When Sentry is not initialized, a red dot indicator appears on the tab.

### Configuration

```neon
sentry:
    # Enable/disable the entire panel (default: true)
    tracyPanel: true

    # Enable/disable captured events section (default: true)
    tracyCapturedEvents: true

    # Choose which fields to display (default: all listed below)
    tracyPanelFields:
        - dsn
        - environment
        - release
        - server_name
        - project
        - service
        - sample_rate
        - traces_sample_rate
```

Any configuration key can be added to `tracyPanelFields`. Values are resolved in order: neon config, Sentry SDK Options (runtime), Bootstrap tags (set via `setService()`, `tag()`, etc.).

### Disabling

```neon
sentry:
    tracyPanel: false
```

### Show only configuration (no captured events)

```neon
sentry:
    tracyCapturedEvents: false
```

### Minimal panel (only status and environment)

```neon
sentry:
    tracyPanelFields:
        - environment
```

---

## Application Integration

**Requires:** `nette/application`
**Default:** enabled when `nette/application` is installed

`ApplicationIntegration` hooks into `Application::$onRequest` and adds a Sentry breadcrumb for each incoming request. The breadcrumb records the presenter name, action, and all request parameters. Parameters matching `redact_keys` (for example a `token` in a password reset link) are sent as `[Filtered]` - see [Redaction](configuration.md#redaction).

Example breadcrumb data:
```
type: navigation
category: nette.presenter
message: Homepage:default
data: { presenter: Homepage, action: default, params: { ... } }
```

To disable:

```neon
sentry:
    dsn: %env.SENTRY_DSN%
    applicationIntegration: false
```

---

## Security Integration

**Requires:** `nette/security`
**Default:** enabled when `nette/security` is installed

`SecurityIntegration` sets the Sentry user context when a user is authenticated. The user `id` is always set. Email and roles are included only when `send_default_pii: true`.

The integration registers an event processor while the container initializes (right after `Bootstrap::init()`), so it covers every request - including requests that never reach `Nette\Application\Application`, such as an API served by PSR-7 middleware. Creating the `Nette\Security\User` service at that point does not read anything: the login state and identity are read only when an event is being processed, so a user who logs in during the request is reported correctly.

User context fields set:

| Field   | Condition                                                           |
|---------|---------------------------------------------------------------------|
| `id`    | Always (when logged in)                                             |
| `email` | Only when `send_default_pii: true` and identity has `email` in data |
| `roles` | Only when `send_default_pii: true` (comma-separated)                |

Example configuration with PII enabled:

```neon
sentry:
    dsn: %env.SENTRY_DSN%
    send_default_pii: true
    securityIntegration: true
```

To disable:

```neon
sentry:
    dsn: %env.SENTRY_DSN%
    securityIntegration: false
```

---

## Session Integration

**Requires:** `nette/http`
**Default:** enabled when `nette/http` is installed

`SessionIntegration` tags every Sentry event with `session_id` when a session is active, so errors from one session can be correlated.

The tag holds a hash of the session ID - the first 16 hex characters of its SHA-256 - never the ID itself: the raw ID in an error report would let anyone who can read it take over the session. To find the events of a session you know the ID of, search for `session_id:` followed by `MichalPospiech\Sentry\Nette\Integration\SessionIntegration::hashId($id)`.

Like the security integration, it is registered while the container initializes and checks the session only when an event is being processed, so it works outside `Nette\Application\Application` too.

To disable:

```neon
sentry:
    dsn: %env.SENTRY_DSN%
    sessionIntegration: false
```

---

## Requests Outside Nette Application

The security and session integrations work in every request handled by the container. `ApplicationIntegration` and `PerformanceMonitor` describe presenter requests, so they stay bound to `Application::$onRequest`.

For other context in requests that do not go through `Nette\Application\Application` - for example an API authenticated by a token rather than `Nette\Security\User` - use the static helpers from your middleware (see [Helper Methods](helpers.md)):

```php
use MichalPospiech\Sentry\Bootstrap;

Bootstrap::setUser(['id' => (string) $apiClient->getId()]);
Bootstrap::tag('api_client', $apiClient->getName());
```

---

## Performance Monitoring

**Requires:** `nette/application`, `nette/http`, `traces_sample_rate` > 0
**Default:** disabled

`PerformanceMonitor` creates a Sentry transaction for each HTTP request, named after the presenter and action (e.g., `Homepage:default`). It reads the `sentry-trace` and `baggage` headers for distributed tracing.

Transaction lifecycle:
- `onRequest` - starts a transaction, sets span on the hub
- `onError` - marks transaction status as `internal_error`
- `onShutdown` - finishes the transaction and clears the span

To enable:

```neon
sentry:
    dsn: %env.SENTRY_DSN%
    traces_sample_rate: 0.1
    performanceMonitoring: true
```

> **Note:** Setting `traces_sample_rate` without `performanceMonitoring: true` enables SDK-level tracing but does NOT create per-request transactions. Set both for full request performance data.
