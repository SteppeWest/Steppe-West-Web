<?php

/** Per-project configuration may live outside the repository and web root. */
class Credentials
{
	public static function load(bool $required = true): void
	{
		$external = getenv('P2Y_CREDENTIALS_FILE');
		$path = $external !== false && $external !== ''
			? $external
			: dirname(__DIR__, 2) . '/.config/credentials.php';
		if (is_file($path) && is_readable($path)) {
			require_once $path;
			return;
		}
		if ($required) {
			throw new RuntimeException('Credentials unavailable. Create .config/credentials.php or set P2Y_CREDENTIALS_FILE to a readable private configuration file.');
		}
	}
}
