#!/usr/bin/env php
<?php
// p2_manager/commands/help.php

require_once __DIR__ . '/../lib/Console.php';

echo <<<HELP
Yii project CLI (“p2y”) — available commands:

Work in progress: see p2_manager/STATUS.txt before running mutating commands.
Configuration: .config/credentials.php (or P2Y_CREDENTIALS_FILE override).
Setup instructions: p2_manager/STATUS.txt; example: p2_manager/credentials.example.php.

  help             Show this help text
  clean [-r]       Clear runtime files & published assets (local or remote)
  compose [-r]     Run composer update in p2_yii2 (local or remote)
  init [-r]        Initialize environment (local or remote)
  backup [-r]      Database & codebase backup (local or remote)
  update [-r]      GitHub sync (remote only)
  dbsync           Update remote DB with data from local DB
  compress         Minify assets & views (local only)
  expand           Un-minify assets & views (local only)
  minify           Sync formatted copies and minify deployment PHP/CSS/JS files (local only)

  deploy           Deploy code to public_html via rsync/ssh


  …

Usage:
  ./p2y <command> [args…]

HELP;

