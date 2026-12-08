<?php
/**
 * Copy to p2_manager/credentials.php, edit for your account, then move to
 * .config/credentials.php. Never commit the configured copy.
 */

// SSH_ALIAS refers to a host entry in ~/.ssh/config, including its key/port.
define('SSH_ALIAS', 'my-site');
define('SSH_USER', 'your-hosting-user');
define('SSH_HOST', 'your-ssh-host');
define('SSH_PORT', 22); // Use the SSH port supplied by your hosting account.
// Project root relative to the remote SSH user's home, NOT public_html.
// Replace this example with your host's actual directory layout.
define('SSH_REMOTE_DIR', 'domains/example.com');

// Db::dump uses these on whichever machine executes it. Local and remote
// credentials.php files may therefore need different database values.
define('DB_HOST', 'localhost');
define('DB_USER', 'your-database-user');
define('DB_NAME', 'your-database-name');
define('DB_PASS', 'replace-with-your-database-password');
