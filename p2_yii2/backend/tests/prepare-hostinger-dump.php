<?php
/** Offline deployment-copy builder. Never connects to a database or prints secrets.
 * Usage: php backend/tests/prepare-hostinger-dump.php SOURCE.sql OUTPUT.sql CREDENTIALS.txt
 */
if (PHP_SAPI !== 'cli' || $argc !== 4) throw new RuntimeException('Supply source, output and credentials paths.');
[$script, $source, $output, $credentials] = $argv;
if (!is_file($source) || file_exists($output) || file_exists($credentials)) {
	throw new RuntimeException('Source must exist; output files must not already exist.');
}
$sql = file_get_contents($source);
$sourceHash = hash('sha256', $sql);

function statementEnd(string $sql, int $start): int
{
	$quoted = false;
	for ($i = $start, $n = strlen($sql); $i < $n; $i++) {
		if ($quoted && $sql[$i] === '\\') { $i++; continue; }
		if ($sql[$i] === "'") {
			if ($quoted && ($sql[$i + 1] ?? '') === "'") { $i++; continue; }
			$quoted = !$quoted;
		}
		if (!$quoted && $sql[$i] === ';') return $i;
	}
	throw new RuntimeException('Unterminated SQL statement.');
}

/** Preserve raw SQL values; never evaluate or execute SQL. */
function tuples(string $body): array
{
	$rows = []; $values = []; $start = 0; $quoted = false; $inside = false;
	for ($i = 0, $n = strlen($body); $i < $n; $i++) {
		$c = $body[$i];
		if ($quoted && $c === '\\') { $i++; continue; }
		if ($c === "'") {
			if ($quoted && ($body[$i + 1] ?? '') === "'") { $i++; continue; }
			$quoted = !$quoted; continue;
		}
		if ($quoted) continue;
		if ($c === '(') { if ($inside) throw new RuntimeException('Unexpected SQL expression.'); $inside = true; $start = $i + 1; }
		elseif ($inside && ($c === ',' || $c === ')')) {
			$values[] = trim(substr($body, $start, $i - $start)); $start = $i + 1;
			if ($c === ')') { $rows[] = $values; $values = []; $inside = false; }
		} elseif (!$inside && !ctype_space($c) && $c !== ',') throw new RuntimeException('Unexpected SQL tuple content.');
	}
	if ($quoted || $inside) throw new RuntimeException('Incomplete SQL tuple.');
	return $rows;
}

function inserts(string $sql): array
{
	preg_match_all('/INSERT INTO `(sw_[a-z_]+)` \(([^)]+)\) VALUES\s*/', $sql, $matches, PREG_OFFSET_CAPTURE);
	$result = [];
	foreach ($matches[0] as $i => [$header, $start]) {
		$table = $matches[1][$i][0];
		$end = statementEnd($sql, $start + strlen($header));
		$columns = array_map(fn ($v) => trim($v, " `\t\r\n"), explode(',', $matches[2][$i][0]));
		$rows = tuples(substr($sql, $start + strlen($header), $end - $start - strlen($header)));
		foreach ($rows as $row) if (count($row) !== count($columns)) throw new RuntimeException('Column count mismatch: ' . $table);
		$result[] = compact('table', 'start', 'end', 'header', 'columns', 'rows');
	}
	return $result;
}
function scalar(string $raw): string { return trim($raw, "'"); }
function quoteSql(string $value): string { return "'" . str_replace(['\\', "'", "\0", "\n", "\r"], ['\\\\', "\\'", '\\0', '\\n', '\\r'], $value) . "'"; }
function secret(): string { return rtrim(strtr(base64_encode(random_bytes(24)), '+/', '-_'), '='); }

$all = inserts($sql);
$tables = [];
foreach ($all as $insert) $tables[$insert['table']][] = $insert;
foreach (['sw_user', 'sw_profile', 'sw_auth_assignment'] as $table) {
	if (count($tables[$table] ?? []) !== 1) throw new RuntimeException('Expected exactly one INSERT for ' . $table);
}
$users = $tables['sw_user'][0];
$userRows = array_map(fn ($r) => array_combine($users['columns'], $r), $users['rows']);
$ids = array_map(fn ($r) => (int)$r['id'], $userRows);
$newId = max($ids) + 1;
$keptIds = [1, 4];
$kept = array_values(array_filter($userRows, fn ($r) => in_array((int)$r['id'], $keptIds, true)));
if (count($kept) !== 2) throw new RuntimeException('Missing retained users.');
foreach ($userRows as $row) if (in_array(scalar($row['username']), ['erkaiym'], true)
	|| scalar($row['email']) === 'erkaiym@steppewest.com') throw new RuntimeException('New account already exists.');
$roleFound = false;
foreach ($tables['sw_auth_item'] ?? [] as $insert) foreach ($insert['rows'] as $row) {
	$record = array_combine($insert['columns'], $row);
	if (scalar($record['name']) === 'bek' && (int)$record['type'] === 1) $roleFound = true;
}
if (!$roleFound) throw new RuntimeException('Required bek role is absent.');
$now = time();
$new = array_fill_keys($users['columns'], 'NULL');
foreach (['id' => $newId, 'flags' => 0, 'confirmed_at' => $now, 'updated_at' => $now, 'created_at' => $now,
	'auth_tf_enabled' => 0, 'gdpr_consent' => 0, 'gdpr_deleted' => 0] as $key => $value) $new[$key] = (string)$value;
$new['username'] = quoteSql('erkaiym');
$new['email'] = quoteSql('erkaiym@steppewest.com');
$kept[] = $new;
$passwords = [];
foreach ($kept as &$row) {
	$password = secret();
	$row['password_hash'] = quoteSql(password_hash($password, PASSWORD_BCRYPT, ['cost' => 13]));
	$row['auth_key'] = quoteSql(secret());
	$row['password_changed_at'] = 'NULL';
	$passwords[scalar($row['username'])] = $password;
}
unset($row);
$retainedIds = [1, 4, $newId];
$changedTables = ['sw_user', 'sw_profile', 'sw_auth_assignment'];
$replacements = [];
$counts = [];
foreach ($all as $insert) {
	$table = $insert['table'];
	if (!in_array($table, $changedTables, true)) continue;
	$records = array_map(fn ($r) => array_combine($insert['columns'], $r), $insert['rows']);
	if ($table === 'sw_user') $records = $kept;
	else {
		$records = array_values(array_filter($records, fn ($r) => in_array((int)scalar($r['user_id']), $keptIds, true)));
		$newRecord = array_fill_keys($insert['columns'], 'NULL');
		$newRecord['user_id'] = (string)$newId;
		if ($table === 'sw_profile') $newRecord['name'] = quoteSql('Erkaiym');
		else { $newRecord['item_name'] = quoteSql('bek'); $newRecord['created_at'] = (string)$now; }
		$records[] = $newRecord;
	}
	$rows = array_map(fn ($r) => '(' . implode(', ', array_map(fn ($c) => $r[$c], $insert['columns'])) . ')', $records);
	$text = $insert['header'] . implode(",\n", $rows) . ';';
	$replacements[] = [$insert['start'], $insert['end'] - $insert['start'] + 1, $text];
	$counts[$table] = ['before' => count($insert['rows']), 'after' => count($rows)];
}
// The supplied dump has no tokens or social accounts; refuse rather than silently preserve test-user authentication data.
foreach (['sw_token', 'sw_social_account'] as $table) {
	if (!empty($tables[$table])) throw new RuntimeException('Review populated authentication table before proceeding: ' . $table);
}
usort($replacements, fn ($a, $b) => $b[0] <=> $a[0]);
$copy = $sql;
foreach ($replacements as [$start, $length, $text]) $copy = substr_replace($copy, $text, $start, $length);
$copy = preg_replace_callback('/ALTER TABLE `sw_user`[^;]*;/', fn ($m) => preg_replace('/AUTO_INCREMENT=\d+/', 'AUTO_INCREMENT=' . ($newId + 1), $m[0]), $copy);
// Verify every non-user table's INSERT is byte-for-byte unchanged.
$after = inserts($copy);
$beforeUnchanged = []; $afterUnchanged = [];
foreach ($all as $i) if (!in_array($i['table'], $changedTables, true)) $beforeUnchanged[] = substr($sql, $i['start'], $i['end'] - $i['start'] + 1);
foreach ($after as $i) if (!in_array($i['table'], $changedTables, true)) $afterUnchanged[] = substr($copy, $i['start'], $i['end'] - $i['start'] + 1);
if ($beforeUnchanged !== $afterUnchanged) throw new RuntimeException('Unrelated table content changed.');
// Verify all other bytes too, apart from these three INSERTs and the user AUTO_INCREMENT.
$mask = function ($text) use ($changedTables) {
	$parts = array_reverse(inserts($text));
	foreach ($parts as $i) if (in_array($i['table'], $changedTables, true)) {
		$text = substr_replace($text, '-- deployment user data', $i['start'], $i['end'] - $i['start'] + 1);
	}
	return preg_replace('/(ALTER TABLE `sw_user`[^;]*AUTO_INCREMENT=)\d+/', '$1<NEXT>', $text);
};
if ($mask($sql) !== $mask($copy)) throw new RuntimeException('Unexpected dump differences.');
foreach ($kept as $row) {
	if (!password_verify($passwords[scalar($row['username'])], scalar($row['password_hash']))) throw new RuntimeException('Password verification failed.');
}
if (hash_file('sha256', $source) !== $sourceHash) throw new RuntimeException('Source changed during preparation.');
umask(0077);
$credentialText = "PRIVATE — Hostinger temporary credentials\nDo not upload this file or commit it to git. Share each password only with its account holder using a secure channel.\nAll three accounts must change password before accessing the backend.\n\n";
foreach ($kept as $row) $credentialText .= 'ID: ' . $row['id'] . "\nUsername: " . scalar($row['username']) . "\nEmail: " . scalar($row['email']) . "\nTemporary password: " . $passwords[scalar($row['username'])] . "\n\n";
foreach ([$output => $copy, $credentials => $credentialText] as $path => $content) {
	$handle = fopen($path, 'x');
	if (!$handle) throw new RuntimeException('Cannot create output.');
	if (fwrite($handle, $content) !== strlen($content)) throw new RuntimeException('Incomplete output.');
	fclose($handle); chmod($path, 0600);
}
echo json_encode(['source_sha256' => $sourceHash, 'output_sha256' => hash_file('sha256', $output),
	'new_user_id' => $newId, 'changed_tables' => $counts, 'unchanged_other_inserts' => count($beforeUnchanged),
	'source_unchanged' => true, 'plaintext_passwords_in_sql' => false], JSON_PRETTY_PRINT) . "\n";
