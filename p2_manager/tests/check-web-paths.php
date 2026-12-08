<?php
/** Static check: resolve entry-script requires as if copied into public_html. */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$appName = 'p2_yii2';
$files = [];
foreach (['dev', 'prod'] as $env) {
	foreach (['frontend', 'backend'] as $endpoint) {
		foreach (glob("{$root}/{$appName}/environments/{$env}/{$endpoint}/web/*.php") ?: [] as $path) {
			$files[$path] = $endpoint;
		}
	}
}
foreach (['frontend' => 'public_html', 'backend' => 'public_html/sub_backend'] as $endpoint => $dir) {
	foreach (glob("{$root}/{$dir}/index*.php") ?: [] as $path) $files[$path] = $endpoint;
}
$normalise = static function (string $path): string {
	$parts = [];
	foreach (explode('/', $path) as $part) {
		if ($part === '' || $part === '.') continue;
		if ($part === '..') array_pop($parts);
		else $parts[] = $part;
	}
	return '/' . implode('/', $parts);
};
$assignment = <<<'REGEX'
~\$appfolder\s*=\s*['"]([^'"]+)['"]~
REGEX;
$endpointAssignment = <<<'REGEX'
~\$endpoint\s*=\s*['"]([^'"]+)['"]~
REGEX;
$requirePattern = <<<'REGEX'
~\brequire\s+__DIR__\s*\.\s*(['"])(.*?)\1\s*\.\s*\$appfolder~
REGEX;
$failures = [];
if (count($files) < 6) $failures[] = 'Missing expected development/production entry scripts.';
foreach ($files as $path => $endpoint) {
	$source = file_get_contents($path);
	$relative = substr($path, strlen($root) + 1);
	if (!preg_match($assignment, $source, $folder) || $folder[1] !== $appName) {
		$failures[] = "{$relative}: wrong or unrecognised appfolder";
		continue;
	}
	if (!preg_match($endpointAssignment, $source, $entry) || $entry[1] !== $endpoint) {
		$failures[] = "{$relative}: wrong endpoint";
	}
	$requires = count(array_filter(token_get_all($source), static fn ($t) => is_array($t) && $t[0] === T_REQUIRE));
	preg_match_all($requirePattern, $source, $matches, PREG_SET_ORDER);
	if (!$requires || count($matches) !== $requires) $failures[] = "{$relative}: unrecognised require expression; review it explicitly";
	$destination = $root . ($endpoint === 'frontend' ? '/public_html' : '/public_html/sub_backend');
	foreach ($matches as $match) {
		if ($normalise($destination . $match[2] . $folder[1]) !== $root . '/' . $appName) {
			$failures[] = "{$relative}: require points outside the intended application root";
		}
	}
}
if ($failures) {
	fwrite(STDERR, implode("\n", $failures) . "\n");
	exit(1);
}
echo 'PASS: ' . count($files) . " entry scripts resolve all recognised require prefixes to {$appName}/ from their public destinations.\n";
echo "Static layout check only: dependencies, runtime config, permissions and HTTP responses are not tested.\n";
