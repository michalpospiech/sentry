# Configuration Reference

## Environment Variables

### Required

| Variable     | Description                           |
|--------------|---------------------------------------|
| `SENTRY_DSN` | DSN from your Sentry project settings |

### Recommended

| Variable                      | Default      | Description                                                                                                           |
|-------------------------------|--------------|-----------------------------------------------------------------------------------------------------------------------|
| `SENTRY_ENABLED`              | `1`          | Set to `0` to disable Sentry without removing the DSN                                                                 |
| `APP_ENV`                     | -            | Active environment (`production`, `staging`, `dev`). Falls back to `SENTRY_ENVIRONMENT`                               |
| `SENTRY_ENVIRONMENT`          | `production` | Fallback if `APP_ENV` is not set                                                                                      |
| `SENTRY_SAMPLE_RATE`          | `1.0`        | Error event sampling rate (0.0–1.0)                                                                                   |
| `SENTRY_TRACES_SAMPLE_RATE`   | -            | Performance monitoring sampling rate (0.0–1.0). Omit to disable tracing                                               |
| `SENTRY_SEND_DEFAULT_PII`     | `false`      | Set to `true` to include PII (user email, IP, etc.) in events                                                         |
| `APP_VERSION`                 | -            | Used for release auto-detection. Falls back to `SENTRY_RELEASE` → `BITBUCKET_COMMIT` → `GIT_COMMIT` → `CI_COMMIT_SHA` → `GITHUB_SHA` |
| `BITBUCKET_COMMIT`            | -            | Git commit SHA. Used for release and `git.commit` tag when `APP_VERSION` is absent                                    |
| `GITHUB_SHA`                  | -            | Git commit SHA set by GitHub Actions. Lowest-priority fallback for release and `git.commit` tag                       |
| `SENTRY_HTTP_TIMEOUT`         | `5`          | Total HTTP request timeout in seconds                                                                                 |
| `SENTRY_HTTP_CONNECT_TIMEOUT` | `2`          | TCP connection timeout in seconds                                                                                     |
| `SENTRY_SERVER_NAME`          | -            | Server name override. Falls back to `HOSTNAME`                                                                        |
| `HOSTNAME`                    | -            | Used as server name when `SENTRY_SERVER_NAME` is not set                                                              |

---

## Bootstrap::init() Config Keys

All keys are optional unless noted. Keys listed here can be passed as the `$config` array to `Bootstrap::init()`.

| Key                    | Type      | Default      | Env Fallback                                                                       | Description                                                                                                                                                                          |
|------------------------|-----------|--------------|------------------------------------------------------------------------------------|--------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| `service`              | string    | -            | -                                                                                  | Application/service name. Strongly recommended - treated as required by convention                                                                                                   |
| `project`              | string    | -            | -                                                                                  | Project or module name                                                                                                                                                               |
| `stack`                | string    | -            | -                                                                                  | App type (`php`, `legacy`, `cli`, `worker`)                                                                                                                                          |
| `enabled`              | bool      | `true`       | `SENTRY_ENABLED`                                                                   | Explicit on/off switch. `false` → safe no-op                                                                                                                                         |
| `dsn`                  | string    | -            | `SENTRY_DSN`                                                                       | Sentry DSN override                                                                                                                                                                  |
| `require_dsn` | bool | `false` | - | Throw `MichalPospiech\Sentry\MissingDsnException` from `Bootstrap::init()` when Sentry is enabled but no DSN is configured, instead of silently doing nothing |
| `environment`          | string    | `production` | `APP_ENV` / `SENTRY_ENVIRONMENT`                                                   | Active environment name                                                                                                                                                              |
| `release`              | string    | autodetect   | `APP_VERSION`, `SENTRY_RELEASE`, `BITBUCKET_COMMIT`, `GIT_COMMIT`, `CI_COMMIT_SHA`, `GITHUB_SHA` | Release identifier (commit SHA or version string)                                                                                                                                    |
| `server_name`          | string    | -            | `HOSTNAME` / `SENTRY_SERVER_NAME`                                                  | Server name attached to every event                                                                                                                                                  |
| `log_url` | bool | `true` | - | Whether to tag events with the request URL as `url` (scheme + host + path; the query string and fragment are never included) |
| `trust_proxy_headers`  | bool      | `false`      | -                                                                                  | Read URL scheme/host from `X-Forwarded-Proto` / `X-Forwarded-Host`. Enable only behind a trusted reverse proxy                                                                       |
| `async_flush` | bool | `false` | - | On PHP-FPM: registers a shutdown handler that closes the session, calls `fastcgi_finish_request()` once and then flushes the client. Only useful with a buffering transport - see [Async flush](#async-flush) |
| `flush_timeout` | int | `2` | - | Seconds the `async_flush` shutdown handler waits for the client to deliver queued events. Cannot be set via env var |
| `http_connect_timeout` | int       | `2`          | `SENTRY_HTTP_CONNECT_TIMEOUT`                                                      | TCP connect timeout in seconds                                                                                                                                                       |
| `http_timeout`         | int       | `5`          | `SENTRY_HTTP_TIMEOUT`                                                              | Total HTTP request timeout in seconds                                                                                                                                                |
| `sample_rate`          | float 0–1 | `1.0`        | `SENTRY_SAMPLE_RATE`                                                               | Error event sampling rate                                                                                                                                                            |
| `traces_sample_rate`   | float 0–1 | -            | `SENTRY_TRACES_SAMPLE_RATE`                                                        | Performance monitoring sampling rate. Omit to disable tracing                                                                                                                        |
| `send_default_pii`     | bool      | `false`      | `SENTRY_SEND_DEFAULT_PII`                                                          | Include PII (user email, IP, cookies) in events. Keep disabled by default                                                                                                            |
| `ignore_exceptions`    | string[]  | `[]`         | -                                                                                  | Fully-qualified exception class names to suppress                                                                                                                                    |
| `redact_keys` | string[] | (see below) | - | Keys whose values are replaced with `[Filtered]` (case-insensitive) in request data, query string, URL, headers, extra and contexts - see [Redaction](#redaction). Default list: `password`, `pass`, `passwd`, `secret`, `token`, `access_token`, `refresh_token`, `authorization`, `api_key`, `apiKey`. A non-empty list replaces the defaults; an empty list means the defaults |
| `drop_environments` | string[] | `[]` | - | Events and transactions are silently dropped in these environments (e.g., `['dev']`) |
| `max_value_length`     | int       | `1024`       | -                                                                                  | Truncate string values in payloads to this length                                                                                                                                    |
| `in_app_include`       | string[]  | `[]`         | -                                                                                  | Namespaces/paths to mark as in-app for better grouping in Sentry UI                                                                                                                  |
| `options` | array | `[]` | - | Raw merge into Sentry SDK options, see [Advanced SDK Options](#advanced-sdk-options). `before_send` / `before_send_transaction` are chained after the package's own instead of replacing them |
| `context_provider`     | callable  | -            | -                                                                                  | Receives `Sentry\State\Scope` to enrich tags/extras. Exceptions are swallowed                                                                                                        |

---

## Automatic Tags

These tags are set on every event without any configuration:

| Tag                | Value                                                                                                  |
|--------------------|--------------------------------------------------------------------------------------------------------|
| `php.version`      | PHP version string                                                                                     |
| `sapi`             | PHP SAPI name (`fpm-fcgi`, `cli`, …)                                                                   |
| `php.memory_limit` | Value of `memory_limit` from `php.ini`                                                                 |
| `git.commit`       | First non-empty value from `BITBUCKET_COMMIT` → `GIT_COMMIT` → `CI_COMMIT_SHA` → `GITHUB_SHA`. Omitted if none is set |
| `url`              | Request URL: scheme + host + path, without the query string and fragment. Omitted in CLI or with `log_url: false` |

---

## Recommended Tag Standard

These tags are set via config keys and form the company-wide standard:

| Tag           | Config Key    | Recommended Value                           |
|---------------|---------------|---------------------------------------------|
| `service`     | `service`     | Application/service name. Treat as required |
| `project`     | `project`     | Project or module name                      |
| `stack`       | `stack`       | `php` / `legacy` / `cli` / `worker`         |
| `environment` | `environment` | `production` / `staging` / `dev`            |
| `release`     | `release`     | Commit SHA or version identifier            |

---

## Advanced SDK Options

The `options` key merges directly into the underlying Sentry SDK init options. Use it when you want a typed way to build raw SDK options, especially for keys that are not exposed as first-class package config keys:

```php
use MichalPospiech\Sentry\ConfigurationBuilder;

Bootstrap::init([
    'service' => 'my-service',
    'options' => ConfigurationBuilder::create()
        ->withMaxBreadcrumbs(50)
        ->withAttachStacktrace(true)
        ->build(),
]);
```

`ConfigurationBuilder` is a typed helper for the installed `\Sentry\init()` option surface. It only builds raw Sentry SDK options for the `options` key.

Do not use it for package-level keys like `service`, `project`, `stack`, `dsn`, `environment`, `release`, `server_name`, `async_flush`, `flush_timeout`, `context_provider`, `log_url`, `trust_proxy_headers`, or Nette-only keys such as `captureMessages`, `performanceMonitoring`, or `tracyPanel`.

Only include keys supported by the `sentry/sentry` package. See the [full Sentry PHP options reference](https://docs.sentry.io/platforms/php/configuration/options/).

> **Note:** Keys passed via `options` are merged last and will override any internally computed defaults - except `before_send` and `before_send_transaction`, see below.

### `before_send` and `before_send_transaction`

A `before_send` or `before_send_transaction` callback passed in `options` (directly or via `ConfigurationBuilder::withBeforeSend()` / `withBeforeSendTransaction()`) does not replace the package's own callback; it is chained after it:

1. The package drops the event when the environment is in `drop_environments`, then redacts it (see [Redaction](#redaction)).
2. Your callback receives the already redacted event and the `EventHint`.
3. The event is recorded for the Tracy panel (events only, not transactions).

When any step returns `null`, the event is dropped and the following steps do not run.

```php
Bootstrap::init([
    'service' => 'my-service',
    'options' => [
        'before_send' => static function (\Sentry\Event $event, ?\Sentry\EventHint $hint): ?\Sentry\Event {
            return str_contains((string) $event->getMessage(), 'healthcheck') ? null : $event;
        },
    ],
]);
```

---

## Redaction

Every event and transaction passes through the package's redaction before it is sent. Values are replaced with `[Filtered]`; keys are matched case-insensitively against `redact_keys`:

| Part of the event            | What is redacted                                                                                                    |
|------------------------------|---------------------------------------------------------------------------------------------------------------------|
| `request.data`               | Values of matching keys, at any depth. A raw JSON body is decoded first; a raw form body is handled like a query string |
| `request.query_string`       | Values of matching parameters (`token=abc&page=2` -> `token=[Filtered]&page=2`; `token[]=` matches `token`)        |
| `request.url`                | Values of matching parameters in the query part                                                                    |
| `request.headers`            | Always `Authorization`, `Cookie`, `Set-Cookie`, `X-Api-Token`, `X-Api-Key`, `Proxy-Authorization`, plus headers whose name is in `redact_keys` |
| `request.cookies`            | All values (names are kept)                                                                                         |
| `extra`, `contexts`          | Values of matching keys, at any depth                                                                               |
| breadcrumb data              | Values of matching keys, at any depth, and matching parameters in the query part of a `url` value (HTTP breadcrumbs) |

The request data itself is collected by the SDK (`send_default_pii`, `max_request_body_size`); redaction is a second line of defense for whatever ends up in the event, including data you attach yourself. Tags and breadcrumb messages are not redacted - do not put secrets into them.

---

## SDK Defaults Set by the Package

`Config::buildOptions()` sets these Sentry SDK options. All of them can be overridden through `options` (or `ConfigurationBuilder`):

| SDK option             | Value     | Notes                                                                                                         |
|------------------------|-----------|---------------------------------------------------------------------------------------------------------------|
| `attach_stacktrace`    | `true`    | Message events (`captureMessage()`, Tracy `warning`/`error` logs) get a stack trace. See the note below      |
| `error_types`          | `E_ALL`   | All PHP errors are reported, including deprecations and notices                                              |
| `max_value_length`     | `1024`    | Also exposed as the `max_value_length` key                                                                    |
| `http_connect_timeout` | `2`       | Also exposed as the `http_connect_timeout` key                                                                |
| `http_timeout`         | `5`       | Also exposed as the `http_timeout` key                                                                        |
| `before_send`, `before_send_transaction` | package callbacks | `drop_environments` and redaction; your own callbacks are chained after them               |

**`attach_stacktrace` and grouping.** With a stack trace attached, Sentry groups message events by the stack trace, not by the message text. Different messages logged from the same place (one logging helper, `Tracy\Debugger::log()` called from a shared error handler) therefore end up in one issue, and the same message logged from two places ends up in two. To group messages by their text, turn it off - or set a fingerprint in `before_send`:

```php
Bootstrap::init([
    'service' => 'my-service',
    'options' => [
        'attach_stacktrace' => false,
        'error_types' => E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED,
    ],
]);
```

Exceptions always carry their own stack trace; `attach_stacktrace` does not affect them.

---

## Async flush

The Sentry PHP SDK 4 sends each event synchronously while it is captured (`HttpTransport::send()`), so there is nothing queued for a flush to speed up. `async_flush` is therefore off by default.

Turn it on only when you use a transport that buffers events and sends them on `flush()` (a custom `TransportInterface` passed via `options.transport`). The shutdown handler then:

1. writes and closes the session (`session_write_close()`) - PHP would otherwise save it only after all shutdown functions, so the client could already send its next request and read a stale session (login, CSRF token, OAuth state),
2. calls `fastcgi_finish_request()` - at most once per request,
3. flushes the client, waiting up to `flush_timeout` seconds.

If your application finishes the response itself, call `Bootstrap::finishRequest()` instead of `fastcgi_finish_request()`: it performs steps 1 and 2 and the shutdown handler then does not repeat them. Anything that runs after the response is finished (shutdown functions, destructors) can no longer modify the response or the session.
