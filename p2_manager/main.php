#!/usr/bin/env php
<?php
/**
 * p2_manager/main.php
 * CLI front-controller for a Yii project with a separate public_html web root.
 */

require_once __DIR__ . '/requires.php';

putenv('PATH=/opt/homebrew/bin:/usr/local/bin:' . (getenv('PATH') ?: ''));

// 1) Ensure we’re running from the project root
chdir(__DIR__ . '/..');

// 2) Parse the command name + args
array_shift($argv);                         // drop script name
$cmd  = isset($argv[0]) ? strtolower($argv[0]) : 'help';
$args = array_slice($argv, 1);

// 3) Locate & dispatch to the command script
$cmdFile = preg_match('/^[a-z][a-z0-9-]*$/D', $cmd)
	? __DIR__ . "/commands/{$cmd}.php"
	: '';
if (is_file($cmdFile)) {
	// make $args available to the command
	$GLOBALS['p2y_args'] = $args;
	require $cmdFile;
} else {
	fwrite(STDERR, Console::fail("Unknown command “{$cmd}”.") . "\n");
	fwrite(STDERR, Console::fail("Try: ./p2y help") . "\n");
	exit(1);
}
