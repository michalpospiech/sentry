<?php declare(strict_types = 1);

// Stand-in for PHP-FPM's fastcgi_finish_request(), which does not exist on the CLI.
// Records every call together with the session status at that moment.

/** @var list<int> $GLOBALS['fastcgiFinishRequestCalls'] session_status() at each call */
$GLOBALS['fastcgiFinishRequestCalls'] = [];

if (!function_exists('fastcgi_finish_request')) {
	function fastcgi_finish_request(): bool
	{
		$GLOBALS['fastcgiFinishRequestCalls'][] = session_status();

		return true;
	}
}
