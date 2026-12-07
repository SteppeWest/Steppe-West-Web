<?php
/**
 * p2_manager/requires.php
 * Aggregates all require statements
 */

// Help and local asset tools work without site credentials.
require_once __DIR__ . '/lib/Credentials.php';
Credentials::load(false);

require_once __DIR__ . '/lib/Backup.php';
require_once __DIR__ . '/lib/Console.php';
require_once __DIR__ . '/lib/Db.php';
require_once __DIR__ . '/lib/Files.php';
require_once __DIR__ . '/lib/MinifyManager.php';
require_once __DIR__ . '/lib/Remote.php';
require_once __DIR__ . '/lib/Options.php';
require_once __DIR__ . '/lib/Ssh.php';
