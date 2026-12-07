<?php
require_once __DIR__ . '/../lib/InitManager.php';

try {
	$args = $GLOBALS['p2y_args'] ?? [];
	$remote = false;
	$dryRun = false;
	$environment = null;
	$overwrite = null;
	foreach ($args as $arg) {
		if ($arg === '-r' || $arg === '--remote') $remote = true;
		elseif ($arg === '--dry-run') $dryRun = true;
		elseif (str_starts_with($arg, '--env=')) $environment = substr($arg, 6);
		elseif (in_array($arg, ['--overwrite=y', '--overwrite=n'], true)) $overwrite = substr($arg, 12);
		else throw new RuntimeException('Usage: p2y init [-r|--remote] [--dry-run] [--env=Development|Production] [--overwrite=y|n]');
	}
	$environment ??= $remote ? 'Production' : 'Development';
	if ($remote) {
		Credentials::load();
		$forward = ['php', 'p2y', 'init', '--env=' . $environment];
		if ($overwrite !== null) $forward[] = '--overwrite=' . $overwrite;
		$command = implode(' ', array_map('escapeshellarg', $forward));
		if ($dryRun) {
			echo 'WOULD EXECUTE over SSH: ' . Ssh::command($command) . "\n";
			echo "No SSH connection or writes made. Remote files and prerequisites have not been inspected.\n";
			exit(0);
		}
		exit(Ssh::run($command, true));
	}
	exit(InitManager::run(dirname(__DIR__, 2), $environment, $dryRun, $overwrite));
} catch (Throwable $e) {
	fwrite(STDERR, Console::fail($e->getMessage()) . "\n");
	exit(1);
}
