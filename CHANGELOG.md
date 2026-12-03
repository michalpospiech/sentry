# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Changed
- **Minimum `sentry/sentry` version is now 4.19** (was 4.0). `ConfigurationBuilder` exposes options that older 4.x SDKs reject (`spotlight` since 4.1, `strict_trace_propagation` since 4.12, `before_send_metric` since 4.19); the tests now also run against the lowest allowed dependencies, which revealed this.
- CI runs PHPStan and tests on PHP 8.2, 8.3 and 8.4, tests with the lowest allowed dependencies on PHP 8.2 and the coding standard on PHP 8.4. After a version bump on master it creates the release tag and publishes a GitHub Release with the matching changelog section.
- `SentryPanel::getTab()` and `SentryPanel::getPanel()` declare `string` instead of `string|null` (they never returned `null`; `Tracy\IBarPanel` declares no return type).
- Static analysis upgraded to PHPStan 2 (`phpstan/phpstan ^2.2`, level 8) with `nette/phpstan-rules`; it now covers `tests/` as well.

## [3.0.1] - 2026-12-02

### Changed
- Package description in `composer.json` aligned with the GitHub repository description; it now states the PHP 8.2+ requirement.

## [3.0.0] - 2026-12-02

### Changed
- **Package renamed** from `esportscz/sentry` to `michalpospiech/sentry`. The project continues as a fork maintained by the original author; versions up to 2.2.0 were published as `esportscz/sentry`.
- **Namespace renamed** from `eSportsCZ\Sentry` to `MichalPospiech\Sentry` (including the `Nette` sub-namespace). Configuration keys and behavior are unchanged. See "Upgrading from esportscz/sentry" in the README.
- `LICENSE` keeps the original copyright notice and adds the notice of the new maintainer, as required by the MIT license.
- **Minimum PHP version is now 8.2** (was 7.2). Projects on PHP 7.2 - 8.1 can stay on the 2.x line of `esportscz/sentry`.
- Source code uses native PHP 8 types (typed properties, union and `mixed` types) and the PHP 8.2 coding standard ruleset.
- Nette and Tracy packages moved from the `composer setup` script to `require-dev`; they remain in `suggest` for users.
- CI moved from Bitbucket Pipelines to GitHub Actions (PHPStan and tests on PHP 8.2 and 8.4, coding standard, release tag created from the `composer.json` version).

### Removed
- PHP 7.2 compatible Nette integration (`Nette72` namespace, `src/Nette72/`) - use the `Nette` namespace instead; classes and neon options are identical.
- `phpstan-72.neon` and the `check:phpstan:72` and `setup` Composer scripts.

### Added
- `ConfigurationBuilder` - typed fluent builder for raw Sentry SDK options passed via the `options` key.
- `GITHUB_SHA` (set by GitHub Actions) is now recognized for release auto-detection and the `git.commit` tag, as the last fallback after `BITBUCKET_COMMIT` → `GIT_COMMIT` → `CI_COMMIT_SHA`.

## [2.2.0] - 2026-08-31

### Fixed
- **Errors logged through DI never reached Sentry in Nette applications.** `Debugger::setLogger()` only redirects Tracy's static entry point; Tracy's own DI extension registers its logger service as a `Debugger::getLogger()` factory and the generated `initialize()` materializes it *before* that call, pinning the service to the plain file logger. Anything injecting `Tracy\ILogger` by type — a Nette error presenter, an Apitte error decorator — logged to disk only. `SentryExtension` now autowires `MultiLogger` for `Tracy\ILogger` and drops autowiring from Tracy's logger service, which keeps its own service name and is still chained to by `MultiLogger`, so file logging is unaffected. In practice this is the difference between reporting every production 500 and reporting only the requests browsed with debug mode on.

### Added
- `autowireLogger` (bool, default `true`) — opt out of the autowiring change above when the application deliberately autowires a different `Tracy\ILogger` implementation.
- `docs/nette.md` — new "Logger autowiring" section; `docs/troubleshooting.md` — new "Errors Are Only Reported in Debug Mode" section.

## [2.1.2] - 2026-04-23

### Fixed
- `SecurityIntegration` now defers reading the Nette `User` identity until a Sentry event is actually being processed. The integration registers a Sentry event processor during `Application::$onRequest` instead of calling `$user->isLoggedIn()` / `getIdentity()` eagerly. This fixes immediate logout in apps that split user management per module (e.g. `Admin` / `Front`) by switching the session storage namespace inside `Presenter::checkRequirements()` — the package used to materialize the user state against the default namespace before `checkRequirements()` ran, corrupting the session state.

## [2.1.1] - 2026-04-13

### Fixed
- Removed trailing commas in function call arguments (`ApplicationIntegration`, `SentryLogger`, `SentryPanel`) — trailing commas in calls require PHP 7.3+.
- Removed return type `?string` and parameter type hint `string` from `MultiLogger::log()` and `SentryLogger::log()` to match `Tracy\ILogger` interface signature on PHP 7.2.
- PHPStan configs: `phpstan.neon` (PHP 8.2) now excludes `src/Nette72/`, `phpstan-72.neon` (PHP 7.2) now correctly analyzes `src/Nette72/` and excludes only `src/Nette/`.

### Added
- `ext-json` declared in `composer.json` `require` section.

## [2.1.0] - 2026-04-13

### Added
- **PHP 7.2 compatible Nette integration** (`eSportsCZ\Sentry\Nette72`) — full mirror of `src/Nette/` with PHP 7.2 syntax; all features preserved (extension, Tracy bridge, Tracy panel, Application/Security/Session integrations, Performance Monitor).
- Complete test suite for `Nette72` classes in `tests/Nette72/`.

### Fixed
- `str_contains()` in `Bootstrap::resolveRequestUrl()` replaced with `strpos()` for PHP 7.2 compatibility.

## [2.0.0] - 2026-04-05

### Added
- **Nette DI Extension** (`SentryExtension`) - configure the entire Sentry package via neon config; all `Bootstrap::init()` keys are available as neon parameters with env var fallbacks preserved.
- **Tracy Bridge** - `SentryLogger` implements `Tracy\ILogger` and forwards exceptions/messages to Sentry; `MultiLogger` chains SentryLogger with the original Tracy logger so both work side by side.
- **Tracy Bridge configuration** - `captureMessages` (bool, default true) and `captureLevels` (list of Tracy levels) neon keys control which Tracy events are forwarded to Sentry.
- **Application Integration** - automatically adds presenter name, action, and signal as Sentry breadcrumbs on each Nette request; enabled by default when `nette/application` is available.
- **Security Integration** - sets authenticated user's id, email, and roles as Sentry user context on each request; respects `send_default_pii` setting.
- **Session Integration** - adds `session_id` tag to Sentry events from the current PHP session; requires `nette/http`.
- **Performance Monitoring** - opt-in via `performanceMonitoring: true`; creates a Sentry transaction per HTTP request named after presenter:action, reads `sentry-trace` header for distributed tracing.
- **Tracy Bar Panel** - `SentryPanel` displays Sentry status, masked DSN, environment, release, sample rates, enabled integrations, and a table of captured events during the request (max 50 shown); disable via `tracyPanel: false` in neon config.
- **`Bootstrap::isInitialized()`** - public static getter to check whether Sentry SDK has been initialized.
- **`SentryLogger::getCapturedEvents()`** - returns list of exceptions and messages forwarded to Sentry during the current request.
- **Documentation restructured** - README is now a concise hub; detailed docs moved to `docs/` directory (configuration, nette, helpers, troubleshooting, examples).

### Changed
- Nette packages (`nette/di`, `tracy/tracy`, `nette/application`, `nette/security`, `nette/http`) declared as `suggest` in composer.json - not hard requirements; core package stays on PHP `^7.2 || ^8.0`.
- Version bumped to 2.0.0 (new public API surface: Nette DI extension, Tracy bridge, integration classes).

## [1.3.2] - 2026-04-04

### Fixed
- Removed `composer.lock` from version control - lock files should not be committed in library packages.

## [1.3.1] - 2026-03-27

### Changed
- README rewritten for public release - removed internal onboarding steps, Bitbucket credentials setup, Discord contact, and Nette package references.
- Added package description and keywords to `composer.json` for Packagist discoverability.

## [1.3.0] - 2026-02-27

### Added
- Automatic `url` tag on every web event - full request URL (scheme + host + path + query string); absent in CLI.
- `log_url (bool)` config option (default `true`) - set to `false` to disable the `url` tag entirely.
- `trust_proxy_headers (bool)` config option (default `false`) - when enabled, reads scheme from `X-Forwarded-Proto` and host from `X-Forwarded-Host`; use only when the app runs behind a trusted reverse proxy.
- `RequestUrlTest` covering URL tag resolution, HTTPS detection, proxy header handling, multi-host `X-Forwarded-Host` parsing, and `log_url` opt-out.

## [1.2.0] - 2026-02-19

### Added
- `http_connect_timeout (int)` - TCP connection timeout in seconds (env `SENTRY_HTTP_CONNECT_TIMEOUT`, default `2`).
- `http_timeout (int)` - total HTTP request timeout in seconds (env `SENTRY_HTTP_TIMEOUT`, default `5`).
- `flush_timeout (int)` - how long the shutdown handler waits for Sentry to deliver queued events (default `2`).

## [1.1.0] - 2026-02-19

### Added
- Non-blocking async flush by default (`async_flush: true`) - on PHP-FPM, `fastcgi_finish_request()` is called before flushing so errors never add latency to the user-facing request.
- Automatic `git.commit` tag sourced from `BITBUCKET_COMMIT` → `GIT_COMMIT` → `CI_COMMIT_SHA`.
- Automatic `php.memory_limit` tag from `php.ini`.
- `AsyncFlushTest` and `AsyncFlushDisabledTest`.
- `HighLoadTest` for robustness under concurrent event reporting.

## [1.0.1] - 2026-01-23

### Fixed
- Server name fallback in `Config` now correctly prefers `HOSTNAME` → `SENTRY_SERVER_NAME` → `$_SERVER['SERVER_NAME']`.

## [1.0.0] - 2026-01-23

### Added
- `Bootstrap::init()` - single entry point for Sentry initialization for web and CLI (non-Nette) projects.
- `Config::buildOptions()` - builds Sentry SDK options from config array and environment variables.
- Automatic tags: `php.version`, `sapi`, `environment`, `release`, `server_name`.
- Identification tags: `service`, `project`, `stack`.
- `send_default_pii`, `sample_rate`, `traces_sample_rate` options.
- `ignore_exceptions` and `redact_keys` for privacy and filtering.
- `drop_environments` to suppress events in specific environments.
- `in_app_include` for better Sentry issue grouping.
- `options` escape hatch for raw Sentry SDK option overrides.
- `context_provider` hook for enriching scope with custom tags and extras.
- `Bootstrap::setUser()`, `Bootstrap::tag()`, `Bootstrap::flush()` helper methods.
- `BootstrapTest` and `ConfigTest`.

[3.0.1]: https://github.com/michalpospiech/sentry/releases/tag/3.0.1
[3.0.0]: https://github.com/michalpospiech/sentry/releases/tag/3.0.0
[2.2.0]: https://bitbucket.org/esportscz/sentry/src/2.2.0
[2.1.2]: https://bitbucket.org/esportscz/sentry/src/2.1.2
[2.1.1]: https://bitbucket.org/esportscz/sentry/src/2.1.1
[2.1.0]: https://bitbucket.org/esportscz/sentry/src/2.1.0
[2.0.0]: https://bitbucket.org/esportscz/sentry/src/2.0.0
[1.3.2]: https://bitbucket.org/esportscz/sentry/src/1.3.2
[1.3.1]: https://bitbucket.org/esportscz/sentry/src/1.3.1
[1.3.0]: https://bitbucket.org/esportscz/sentry/src/1.3.0
[1.2.0]: https://bitbucket.org/esportscz/sentry/src/1.2.0
[1.1.0]: https://bitbucket.org/esportscz/sentry/src/v1.1.0
[1.0.1]: https://bitbucket.org/esportscz/sentry/src/1.0.1
[1.0.0]: https://bitbucket.org/esportscz/sentry/src/1.0.0
