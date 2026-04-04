# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.3.2] - 2026-04-04

### Fixed
- Removed `composer.lock` from version control — lock files should not be committed in library packages.

## [1.3.1] - 2026-03-27

### Changed
- README rewritten for public release — removed internal onboarding steps, Bitbucket credentials setup, Discord contact, and Nette package references.
- Added package description and keywords to `composer.json` for Packagist discoverability.

## [1.3.0] - 2026-02-27

### Added
- Automatic `url` tag on every web event — full request URL (scheme + host + path + query string); absent in CLI.
- `log_url (bool)` config option (default `true`) — set to `false` to disable the `url` tag entirely.
- `trust_proxy_headers (bool)` config option (default `false`) — when enabled, reads scheme from `X-Forwarded-Proto` and host from `X-Forwarded-Host`; use only when the app runs behind a trusted reverse proxy.
- `RequestUrlTest` covering URL tag resolution, HTTPS detection, proxy header handling, multi-host `X-Forwarded-Host` parsing, and `log_url` opt-out.

## [1.2.0] - 2026-02-19

### Added
- `http_connect_timeout (int)` — TCP connection timeout in seconds (env `SENTRY_HTTP_CONNECT_TIMEOUT`, default `2`).
- `http_timeout (int)` — total HTTP request timeout in seconds (env `SENTRY_HTTP_TIMEOUT`, default `5`).
- `flush_timeout (int)` — how long the shutdown handler waits for Sentry to deliver queued events (default `2`).

## [1.1.0] - 2026-02-19

### Added
- Non-blocking async flush by default (`async_flush: true`) — on PHP-FPM, `fastcgi_finish_request()` is called before flushing so errors never add latency to the user-facing request.
- Automatic `git.commit` tag sourced from `BITBUCKET_COMMIT` → `GIT_COMMIT` → `CI_COMMIT_SHA`.
- Automatic `php.memory_limit` tag from `php.ini`.
- `AsyncFlushTest` and `AsyncFlushDisabledTest`.
- `HighLoadTest` for robustness under concurrent event reporting.

## [1.0.1] - 2026-01-23

### Fixed
- Server name fallback in `Config` now correctly prefers `HOSTNAME` → `SENTRY_SERVER_NAME` → `$_SERVER['SERVER_NAME']`.

## [1.0.0] - 2026-01-23

### Added
- `Bootstrap::init()` — single entry point for Sentry initialization for web and CLI (non-Nette) projects.
- `Config::buildOptions()` — builds Sentry SDK options from config array and environment variables.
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