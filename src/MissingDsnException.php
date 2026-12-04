<?php declare(strict_types = 1);

namespace MichalPospiech\Sentry;

use RuntimeException;

/**
 * Thrown by Bootstrap::init() when `require_dsn` is true, Sentry is enabled and no DSN is configured.
 */
final class MissingDsnException extends RuntimeException
{

}
