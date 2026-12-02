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
| `environment`          | string    | `production` | `APP_ENV` / `SENTRY_ENVIRONMENT`                                                   | Active environment name                                                                                                                                                              |
| `release`              | string    | autodetect   | `APP_VERSION`, `SENTRY_RELEASE`, `BITBUCKET_COMMIT`, `GIT_COMMIT`, `CI_COMMIT_SHA`, `GITHUB_SHA` | Release identifier (commit SHA or version string)                                                                                                                                    |
| `server_name`          | string    | -            | `HOSTNAME` / `SENTRY_SERVER_NAME`                                                  | Server name attached to every event                                                                                                                                                  |
| `log_url`              | bool      | `true`       | -                                                                                  | Whether to log the full request URL as a `url` tag                                                                                                                                   |
| `trust_proxy_headers`  | bool      | `false`      | -                                                                                  | Read URL scheme/host from `X-Forwarded-Proto` / `X-Forwarded-Host`. Enable only behind a trusted reverse proxy                                                                       |
| `async_flush`          | bool      | `true`       | -                                                                                  | On PHP-FPM: calls `fastcgi_finish_request()` in a shutdown handler so Sentry flushing never adds latency to the user-facing response                                                 |
| `flush_timeout`        | int       | `2`          | -                                                                                  | Seconds the shutdown handler waits for Sentry to deliver queued events. Cannot be set via env var                                                                                    |
| `http_connect_timeout` | int       | `2`          | `SENTRY_HTTP_CONNECT_TIMEOUT`                                                      | TCP connect timeout in seconds                                                                                                                                                       |
| `http_timeout`         | int       | `5`          | `SENTRY_HTTP_TIMEOUT`                                                              | Total HTTP request timeout in seconds                                                                                                                                                |
| `sample_rate`          | float 0–1 | `1.0`        | `SENTRY_SAMPLE_RATE`                                                               | Error event sampling rate                                                                                                                                                            |
| `traces_sample_rate`   | float 0–1 | -            | `SENTRY_TRACES_SAMPLE_RATE`                                                        | Performance monitoring sampling rate. Omit to disable tracing                                                                                                                        |
| `send_default_pii`     | bool      | `false`      | `SENTRY_SEND_DEFAULT_PII`                                                          | Include PII (user email, IP, cookies) in events. Keep disabled by default                                                                                                            |
| `ignore_exceptions`    | string[]  | `[]`         | -                                                                                  | Fully-qualified exception class names to suppress                                                                                                                                    |
| `redact_keys`          | string[]  | (see below)  | -                                                                                  | Request data keys to replace with `[Filtered]`. Default list: `password`, `pass`, `passwd`, `secret`, `token`, `access_token`, `refresh_token`, `authorization`, `api_key`, `apiKey` |
| `drop_environments`    | string[]  | `[]`         | -                                                                                  | Event are silently dropped in these environments (e.g., `['dev']`)                                                                                                                   |
| `max_value_length`     | int       | `1024`       | -                                                                                  | Truncate string values in payloads to this length                                                                                                                                    |
| `in_app_include`       | string[]  | `[]`         | -                                                                                  | Namespaces/paths to mark as in-app for better grouping in Sentry UI                                                                                                                  |
| `options`              | array     | `[]`         | -                                                                                  | Raw merge into Sentry SDK options. See [Sentry PHP options](https://docs.sentry.io/platforms/php/configuration/options/)                                                             |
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
| `url`              | Full request URL (scheme + host + path + query). Omitted in CLI                                        |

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

> **Note:** Keys passed via `options` are merged last and will override any internally computed defaults.
