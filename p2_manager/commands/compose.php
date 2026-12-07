#!/usr/bin/env php
<?php
// p2_manager/commands/compose.php
// Runs `composer update` in the p2_yii2 directory,
// only prints on failure.

require_once __DIR__ . '/../lib/Remote.php';
$args   = $GLOBALS['p2y_args'] ?? [];
$remote = Remote::parseFlag($args);

require_once __DIR__ . '/../lib/Console.php';

$projectDir = realpath(__DIR__ . '/../../p2_yii2');
if (!$projectDir || !is_dir($projectDir)) {
	fwrite(STDERR, "Error: p2_yii2 not found.\n");
	exit(1);
}

chdir($projectDir);
// Force ANSI output even if composer thinks we're in a pipe:
passthru('composer update --ansi', $exitCode);

if ($exitCode !== 0) {
	// Use our Console helper (see below) to print red
	fwrite(STDERR, Console::fail("`composer update` failed (exit code {$exitCode}).") . "\n");
	exit($exitCode);
}

// silent on success
exit(0);
