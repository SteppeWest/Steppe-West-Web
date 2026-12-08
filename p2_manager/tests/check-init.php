<?php
/** Synthetic initializer + filesystem fixtures. Never initializes this project. */
require_once dirname(__DIR__) . '/lib/InitManager.php';
require_once dirname(__DIR__) . '/lib/Credentials.php';
require_once dirname(__DIR__) . '/lib/Ssh.php';
$check = static function (bool $ok, string $message): void {
	if (!$ok) throw new RuntimeException($message);
};
$root = sys_get_temp_dir() . '/p2y-init-test-' . bin2hex(random_bytes(6));
mkdir($root, 0700);
$root = realpath($root);
$put = static function (string $relative, string $contents) use ($root): void {
	$path = $root . '/' . $relative;
	if (!is_dir(dirname($path))) mkdir(dirname($path), 0700, true);
	file_put_contents($path, $contents);
};
$put('p2_yii2/environments/index.php', "<?php return ['Development'=>['path'=>'dev'],'Production'=>['path'=>'prod']];");
foreach (['dev', 'prod'] as $env) {
	$put('p2_yii2/environments/' . $env . '/frontend/web/index.php', 'new-' . $env . '-front');
	$put('p2_yii2/environments/' . $env . '/backend/web/index.php', 'new-' . $env . '-back');
	$put('p2_yii2/environments/' . $env . '/frontend/web/.well-known/test.txt', 'hidden nested file');
	$put('p2_yii2/environments/' . $env . '/frontend/web/skipped.php', 'template skipped');
	$put('p2_yii2/environments/' . $env . '/frontend/web/.htaccess', 'template htaccess');
	$put('p2_yii2/environments/' . $env . '/backend/web/favicon.ico', 'template icon');
}
$put('p2_yii2/environments/yii.htaccess', 'shared htaccess');
$put('p2_yii2/environments/favicon.ico', 'shared icon');
$put('p2_yii2/frontend/web/unrelated.php', 'unrelated staged source');
$put('public_html/index.php', 'old front');
$put('public_html/sub_backend/index.php', 'old back');
$put('public_html/uploads/keep.txt', 'upload');
$put('public_html/.htaccess', 'custom language rules');
$put('public_html/sub_backend/favicon.ico', 'custom icon');
$put('p2_yii2/init', <<<'PHP'
<?php
file_put_contents(__DIR__ . '/ran.txt', getcwd());
if (is_file(__DIR__ . '/fail')) exit(7);
if (is_file(__DIR__ . '/quit')) { echo "Quit initialization.\n"; exit(0); }
$environment = in_array('--env=Production', $argv, true) ? 'prod' : 'dev';
$files = ['frontend/web/index.php', 'backend/web/index.php', 'frontend/web/.well-known/test.txt', 'frontend/web/.htaccess', 'backend/web/favicon.ico'];
foreach ($files as $file) {
    if (!is_dir(dirname(__DIR__ . '/' . $file))) mkdir(dirname(__DIR__ . '/' . $file), 0700, true);
    copy(__DIR__ . '/environments/' . $environment . '/' . $file, __DIR__ . '/' . $file);
    echo "   generate $file\n";
}
echo "... initialization completed.\n";
PHP);
$snapshot = static function () use ($root): array {
	$result = [];
	$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
	foreach ($it as $file) if ($file->isFile()) $result[substr($file->getPathname(), strlen($root))] = hash_file('sha256', $file->getPathname());
	ksort($result); return $result;
};
$before = $snapshot();
ob_start();
$check(InitManager::run($root, 'Development', true) === 0, 'Dry run failed');
ob_end_clean();
$check($before === $snapshot(), 'Dry run changed files');
ob_start();
$check(InitManager::run($root, 'Development', false) === 0, 'Init wrapper failed');
ob_end_clean();
$check(file_get_contents($root . '/p2_yii2/ran.txt') === $root . '/p2_yii2', 'Incorrect Yii cwd');
$check(file_get_contents($root . '/public_html/index.php') === 'new-dev-front', 'Frontend not replaced');
$check(file_get_contents($root . '/public_html/sub_backend/index.php') === 'new-dev-back', 'Backend not replaced');
$check(!file_exists($root . '/p2_yii2/frontend/web/index.php'), 'Entry file was copied rather than moved');
$check(file_exists($root . '/public_html/.well-known/test.txt'), 'Hidden/nested file missing');
$check(file_get_contents($root . '/public_html/.htaccess') === 'custom language rules', 'Custom language htaccess overwritten');
$check(file_get_contents($root . '/public_html/sub_backend/favicon.ico') === 'custom icon', 'Custom favicon overwritten');
$check(file_get_contents($root . '/public_html/sub_backend/.htaccess') === 'shared htaccess', 'Missing htaccess not installed');
$check(file_get_contents($root . '/public_html/favicon.ico') === 'shared icon', 'Missing icon not installed');
$check(file_get_contents($root . '/public_html/uploads/keep.txt') === 'upload', 'Unrelated public content removed');
$check(file_exists($root . '/p2_yii2/frontend/web/unrelated.php') && !file_exists($root . '/public_html/unrelated.php'), 'Unrelated staged file moved');
$check(!file_exists($root . '/public_html/skipped.php'), 'Unreported file moved');
$backups = glob($root . '/.config/init-backups/*/public_html/index.php');
$check(count($backups) === 1 && file_get_contents($backups[0]) === 'old front', 'Replaced entry not backed up');
$put('p2_yii2/fail', 'fail');
$before = $snapshot();
ob_start(); $check(InitManager::run($root, 'Development', false) === 7, 'Child failure not propagated'); ob_end_clean();
$check(file_get_contents($root . '/public_html/index.php') === 'new-dev-front', 'Follow-up ran after failure');
unlink($root . '/p2_yii2/fail');
$put('p2_yii2/quit', 'quit');
ob_start();
try { InitManager::run($root, 'Development', false); throw new LogicException('Quit accepted as completion'); }
catch (RuntimeException $expected) {}
ob_end_clean();
unlink($root . '/p2_yii2/quit');
ob_start(); $check(InitManager::run($root, 'Production', false, 'y') === 0, 'Production failed'); ob_end_clean();
$check(file_get_contents($root . '/public_html/index.php') === 'new-prod-front', 'Production environment not forwarded');
$check(file_get_contents($root . '/public_html/.htaccess') === 'custom language rules', 'Overwrite switch changed protected resource');
// Exercise the real, unmodified Yii initializer too, but only in a tiny fixture.
$stock = $root . '/stock-project';
$put('stock-project/p2_yii2/environments/index.php', "<?php return ['Development'=>['path'=>'dev']];");
$put('stock-project/p2_yii2/environments/dev/frontend/web/index.php', 'stock-generated-front');
$put('stock-project/p2_yii2/environments/dev/backend/web/index.php', 'stock-generated-back');
$put('stock-project/p2_yii2/environments/yii.htaccess', 'stock htaccess');
$put('stock-project/p2_yii2/environments/favicon.ico', 'stock icon');
copy(dirname(__DIR__, 2) . '/p2_yii2/init', $stock . '/p2_yii2/init');
ob_start(); $check(InitManager::run($stock, 'Development', false, 'y') === 0, 'Stock Yii init failed'); ob_end_clean();
$check(file_get_contents($stock . '/public_html/index.php') === 'stock-generated-front'
	&& file_get_contents($stock . '/public_html/sub_backend/index.php') === 'stock-generated-back', 'Stock Yii report not understood');
// Shell-test quoting with a fake ssh executable, never a network connection.
$put('fake-credentials.php', "<?php define('SSH_ALIAS','fixture-alias'); define('SSH_PORT',2222); define('SSH_REMOTE_DIR',\"domains/site with space and 50%\");");
putenv('P2Y_CREDENTIALS_FILE=' . $root . '/fake-credentials.php');
$put('bin/ssh', "#!/bin/sh\nprintf '%s\\n' \"\$@\" > \"\$P2Y_SSH_TEST_CAPTURE\"\nexit 9\n");
chmod($root . '/bin/ssh', 0700);
putenv('PATH=' . $root . '/bin:' . getenv('PATH'));
putenv('P2Y_SSH_TEST_CAPTURE=' . $root . '/ssh-args.txt');
$check(Ssh::run("printf '%s' 'quoted value'", true, null, false) === 9, 'SSH exit code lost');
$captured = file_get_contents($root . '/ssh-args.txt');
$check(str_contains($captured, "-p\n2222\n--\nfixture-alias\n")
	&& str_contains($captured, 'site with space and 50%') && str_contains($captured, '"$HOME"/'), 'SSH arguments escaped incorrectly');
$put('p2_yii2/environments/dev/frontend/web/linked.php', 'temporary');
unlink($root . '/p2_yii2/environments/dev/frontend/web/linked.php');
symlink($root . '/public_html/index.php', $root . '/p2_yii2/environments/dev/frontend/web/linked.php');
try { InitManager::run($root, 'Development', true); throw new LogicException('Symlink accepted'); }
catch (RuntimeException $expected) {}
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
foreach ($it as $file) {
	if ($file->isDir() && !$file->isLink()) rmdir($file->getPathname());
	else unlink($file->getPathname());
}
rmdir($root);
echo "PASS: dry-run, Yii cwd/environment, selective moves, hidden files, protected custom resources, backups, preserved uploads, child failure/quit, symlink rejection and mocked SSH quoting/exit status.\n";
