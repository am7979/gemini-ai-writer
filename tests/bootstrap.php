<?php
// Define minimal constants
if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__);
}
if (!defined('DAY_IN_SECONDS')) {
    define('DAY_IN_SECONDS', 86400);
}
if (!defined('MINUTE_IN_SECONDS')) {
    define('MINUTE_IN_SECONDS', 60);
}
if (!defined('AUTH_KEY')) { define('AUTH_KEY', 'auth'); }
if (!defined('SECURE_AUTH_KEY')) { define('SECURE_AUTH_KEY', 'secure'); }
if (!defined('LOGGED_IN_KEY')) { define('LOGGED_IN_KEY', 'logged'); }
if (!defined('NONCE_KEY')) { define('NONCE_KEY', 'nonce'); }

require __DIR__ . '/wp-compat.php';
