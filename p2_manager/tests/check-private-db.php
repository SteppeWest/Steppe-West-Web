<?php
/** Isolated config loading tests: no Yii bootstrap and no database connection. */
$root = dirname(__DIR__, 2);
$fixture = sys_get_temp_dir() . '/p2y-private-db-test-' . bin2hex(random_bytes(6));
mkdir($fixture, 0700);
foreach (['.config', 'p2_yii2/common/config', 'p2_yii2/environments/dev/common/config',
	'p2_yii2/environments/prod/common/config'] as $dir) {
	mkdir($fixture . '/' . $dir, 0700, true);
}
copy($root . '/p2_yii2/common/config/private-db.php', $fixture . '/p2_yii2/common/config/private-db.php');
$writeDb = static function (string $environment, $value) use ($fixture): void {
	$path = $fixture . '/.config/db-' . $environment . '.php';
	file_put_contents($path, "<?php return " . var_export($value, true) . ";\n");
	chmod($path, 0600);
};
$check = static function (bool $ok, string $reason): void {
	if (!$ok) throw new RuntimeException($reason);
};
$databases = [];
foreach (['dev', 'prod'] as $environment) {
	$databases[$environment] = ['class' => 'yii\\db\\Connection',
		'dsn' => 'mysql:host=fixture;dbname=' . $environment, 'username' => 'fixture',
		'password' => 'synthetic-test-only', 'charset' => 'utf8mb4', 'tablePrefix' => 'fixture_'];
	$writeDb($environment, $databases[$environment]);
	$relative = '/p2_yii2/environments/' . $environment . '/common/config/main-local.php';
	copy($root . $relative, $fixture . $relative);
	$config = require $fixture . $relative;
	$check($config['components']['db'] === $databases[$environment], 'Template selected wrong database');
	// Simulate Yii init copying the template into its installed location.
	copy($fixture . $relative, $fixture . '/p2_yii2/common/config/main-local.php');
	$config = require $fixture . '/p2_yii2/common/config/main-local.php';
	$check($config['components']['db'] === $databases[$environment], 'Installed config selected wrong database');
}
$load = require $fixture . '/p2_yii2/common/config/private-db.php';
$expectFailure = static function (callable $callback) use ($check): void {
	$failed = false;
	try { $callback(); } catch (RuntimeException $e) { $failed = true; }
	$check($failed, 'Invalid or missing private config accepted');
};
unlink($fixture . '/.config/db-prod.php');
$expectFailure(fn () => $load('prod'));
$check($load('dev') === $databases['dev'], 'Missing production config affected development');
$writeDb('prod', 'not-an-array');
$expectFailure(fn () => $load('prod'));
$writeDb('prod', ['dsn' => 'mysql:host=fixture']);
$expectFailure(fn () => $load('prod'));
$expectFailure(fn () => $load('../dev'));
// Remove only this test's synthetic fixture files, never application data.
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($fixture, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
foreach ($it as $file) {
	if ($file->isDir()) rmdir($file->getPathname());
	else unlink($file->getPathname());
}
rmdir($fixture);
echo "PASS: dev/prod template and installed config loading; exact DB arrays; missing/invalid config rejection; no environment fallback.\n";
