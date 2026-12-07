<?php

/** Wrap Yii's unmodified initializer, then relocate only its reported web files. */
class InitManager
{
	public static function run(string $root, string $environment, bool $dryRun, ?string $overwrite = null): int
	{
		$app = $root . '/p2_yii2';
		self::safePath($root, 'p2_yii2/init');
		if (!is_file($app . '/init') || !is_file($app . '/environments/index.php')) {
			throw new RuntimeException('Yii initializer or environment manifest is missing.');
		}
		$environments = require $app . '/environments/index.php';
		if (!isset($environments[$environment]['path'])) throw new RuntimeException('Unknown Yii environment.');
		$relativeEnv = $environments[$environment]['path'];
		self::safePath($app . '/environments', $relativeEnv);
		$sourceRoot = $app . '/environments/' . $relativeEnv;
		$webFiles = [];
		foreach (['frontend' => 'public_html', 'backend' => 'public_html/sub_backend'] as $endpoint => $destination) {
			self::safePath($root, $destination);
			$web = $sourceRoot . '/' . $endpoint . '/web';
			if (!is_dir($web)) continue;
			self::safePath($sourceRoot, $endpoint . '/web');
			$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($web, FilesystemIterator::SKIP_DOTS));
			foreach ($iterator as $file) {
				if ($file->isLink()) throw new RuntimeException('Symlinks in environment web files require explicit review.');
				if ($file->getFilename() === '.DS_Store') continue;
				if (!$file->isFile()) continue;
				$relative = substr($file->getPathname(), strlen($web) + 1);
				if ($endpoint === 'frontend' && ($relative === 'sub_backend' || str_starts_with($relative, 'sub_backend/'))) {
					throw new RuntimeException('Frontend web files must not target the reserved sub_backend directory.');
				}
				$source = $endpoint . '/web/' . $relative;
				$target = $destination . '/' . $relative;
				self::safePath($app, $source);
				self::safePath($root, $target);
				if (is_dir($root . '/' . $target)) throw new RuntimeException('Web file destination is a directory: ' . $target);
				$webFiles[$source] = $target;
			}
		}
		$resources = ['yii.htaccess' => '.htaccess', 'favicon.ico' => 'favicon.ico'];
		foreach ($resources as $source => $target) {
			self::safePath($app, 'environments/' . $source);
			if (!is_file($app . '/environments/' . $source)) throw new RuntimeException('Missing shared resource: ' . $source);
			foreach (['public_html', 'public_html/sub_backend'] as $dir) self::safePath($root, $dir . '/' . $target);
		}
		$args = [PHP_BINARY, 'init', '--env=' . $environment];
		if ($overwrite !== null) $args[] = '--overwrite=' . $overwrite;
		echo ($dryRun ? 'WOULD RUN ' : 'RUN ') . implode(' ', array_map('escapeshellarg', $args)) . " (cwd: p2_yii2/)\n";
		if ($dryRun) {
			foreach ($webFiles as $source => $target) echo 'WOULD MOVE if Yii generates/overwrites/confirms unchanged: p2_yii2/' . $source . ' -> ' . $target . "\n";
			foreach ($resources as $source => $target) {
				foreach (['public_html', 'public_html/sub_backend'] as $dir) {
					echo (file_exists($root . '/' . $dir . '/' . $target) ? 'KEEP existing ' : 'WOULD COPY ') . $dir . '/' . $target . "\n";
				}
			}
			echo "Dry run: Yii init was not executed; no files, keys or permissions changed.\n";
			return 0;
		}
		[$code, $output] = self::runYii($app, $args);
		if ($code !== 0) return $code;
		if (!str_contains($output, '... initialization completed.')) {
			throw new RuntimeException('Yii did not report completed initialization; follow-up operations were not run.');
		}
		// Read the stock initializer's file-action report, including unchanged files.
		preg_match_all('/^\s*(?:generate|overwrite|unchanged)\s+(.+?)\s*$/m', $output, $actions);
		$reported = array_fill_keys($actions[1], true);
		$backupRoot = null;
		foreach ($webFiles as $source => $target) {
			if (!isset($reported[$source])) { echo 'KEEP unreported/skipped source: ' . $source . "\n"; continue; }
			self::safePath($app, $source);
			self::safePath($root, $target);
			$from = $app . '/' . $source;
			$to = $root . '/' . $target;
			if (!is_file($from)) throw new RuntimeException('Yii-reported web file is missing: ' . $source);
			if (in_array(basename($target), ['.htaccess', 'favicon.ico'], true)) {
				if (self::copyIfMissing($from, $to)) {
					if (!unlink($from)) throw new RuntimeException('Cannot remove relocated protected source.');
					echo 'MOVED ' . $target . "\n";
				} else echo 'KEEP existing ' . $target . "\n";
				continue;
			}
			if (is_file($to) && hash_file('sha256', $from) !== hash_file('sha256', $to)) {
				if ($backupRoot === null) {
					self::safePath($root, '.config/init-backups');
					$backupRoot = '.config/init-backups/' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(4));
					echo 'Preserving replaced public files in ' . $backupRoot . "\n";
				}
				self::makeParent($root . '/' . $backupRoot . '/' . $target, 0700);
				if (!copy($to, $root . '/' . $backupRoot . '/' . $target)) throw new RuntimeException('Cannot back up destination: ' . $target);
				chmod($root . '/' . $backupRoot . '/' . $target, 0600);
			}
			self::makeParent($to);
			if (!rename($from, $to)) throw new RuntimeException('Cannot move web file: ' . $source);
			echo 'MOVED ' . $target . "\n";
		}
		foreach ($resources as $source => $target) {
			foreach (['public_html', 'public_html/sub_backend'] as $dir) {
				self::safePath($root, $dir . '/' . $target);
				$to = $root . '/' . $dir . '/' . $target;
				echo (self::copyIfMissing($app . '/environments/' . $source, $to) ? 'COPIED ' : 'KEEP existing ') . $dir . '/' . $target . "\n";
			}
		}
		echo "Init and public-file follow-up complete. Unrelated public files were not removed.\n";
		return 0;
	}

	private static function safePath(string $root, string $relative): void
	{
		if ($relative === '' || str_starts_with($relative, '/') || str_contains($relative, '\\') || str_contains($relative, "\0")) {
			throw new RuntimeException('Invalid project-relative path.');
		}
		$path = $root;
		foreach (explode('/', $relative) as $part) {
			if ($part === '..' || $part === '.' || $part === '') throw new RuntimeException('Unsafe project-relative path.');
			$path .= '/' . $part;
			if (is_link($path)) throw new RuntimeException('Refusing symlink path: ' . $relative);
		}
	}

	private static function makeParent(string $path, int $mode = 0755): void
	{
		$parent = dirname($path);
		if (!is_dir($parent) && !mkdir($parent, $mode, true)) throw new RuntimeException('Cannot create destination directory.');
	}

	private static function copyIfMissing(string $source, string $target): bool
	{
		if (file_exists($target)) return false;
		self::makeParent($target);
		$handle = @fopen($target, 'x'); // Exclusive creation protects against races too.
		if ($handle === false) {
			if (file_exists($target)) return false;
			throw new RuntimeException('Cannot create protected public resource.');
		}
		$input = fopen($source, 'rb');
		$copied = $input === false ? false : stream_copy_to_stream($input, $handle);
		if (is_resource($input)) fclose($input);
		fclose($handle);
		if ($copied === false || $copied !== filesize($source)) {
			throw new RuntimeException('Protected public resource copy failed.');
		}
		return true;
	}

	private static function runYii(string $app, array $args): array
	{
		$pipes = [];
		$process = proc_open($args, [0 => STDIN, 1 => ['pipe', 'w'], 2 => STDERR], $pipes, $app);
		if (!is_resource($process)) throw new RuntimeException('Cannot start Yii init.');
		stream_set_blocking($pipes[1], false);
		$output = '';
		while (!feof($pipes[1])) {
			$read = [$pipes[1]]; $write = null; $except = null;
			if (stream_select($read, $write, $except, null) === false) break;
			$chunk = fread($pipes[1], 8192);
			if ($chunk === false) break;
			$output .= $chunk;
			echo $chunk; // Prompts remain visible while child stdin stays interactive.
		}
		fclose($pipes[1]);
		return [proc_close($process), $output];
	}
}
