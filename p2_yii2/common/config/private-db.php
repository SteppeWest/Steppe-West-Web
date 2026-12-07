<?php

/** Load a private DB component configuration without opening a connection. */
return static function (string $environment): array {
	if (!in_array($environment, ['dev', 'prod'], true)) {
		throw new RuntimeException('Unsupported database configuration environment.');
	}
	$path = dirname(__DIR__, 3) . '/.config/db-' . $environment . '.php';
	if (!is_file($path) || !is_readable($path)) {
		throw new RuntimeException('Missing readable private database configuration: .config/db-' . $environment . '.php');
	}
	$config = require $path;
	if (!is_array($config)) {
		throw new RuntimeException('Private database configuration must return an array.');
	}
	foreach (['class', 'dsn', 'username', 'password'] as $key) {
		if (!isset($config[$key]) || !is_string($config[$key])) {
			throw new RuntimeException('Private database configuration is missing a required string setting.');
		}
	}
	if ($config['class'] === '' || $config['dsn'] === '') {
		throw new RuntimeException('Private database configuration requires class and DSN settings.');
	}
	return $config;
};
