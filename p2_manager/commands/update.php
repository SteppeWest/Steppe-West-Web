#!/usr/bin/env php
<?php
// p2_manager/commands/update.php

require_once __DIR__ . '/../lib/Remote.php';
$args   = $GLOBALS['p2y_args'] ?? [];
$remote = Remote::parseFlag($args);
