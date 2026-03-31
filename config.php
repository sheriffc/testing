<?php
function envOrDefault($name, $default) {
	$value = getenv($name);
	return ($value === false || $value === '') ? $default : $value;
}

define('APP_ENV', envOrDefault('APP_ENV', 'development'));
define('APP_AUTO_MIGRATE', envOrDefault('APP_AUTO_MIGRATE', APP_ENV === 'production' ? '0' : '1'));

define('DB_HOST', envOrDefault('DB_HOST', 'localhost'));
define('DB_PORT', envOrDefault('DB_PORT', '8889'));
define('DB_USER', envOrDefault('DB_USER', 'root'));
define('DB_PASS', envOrDefault('DB_PASS', 'root')); // Local defaults only; override in production.
define('DB_NAME', envOrDefault('DB_NAME', 'stock_inventory'));

define('APP_FROM_EMAIL', envOrDefault('APP_FROM_EMAIL', 'noreply@example.com'));
define('APP_FROM_NAME', envOrDefault('APP_FROM_NAME', 'Mack Pharmacy Inventory System'));

define('SMTP_HOST', envOrDefault('SMTP_HOST', ''));
define('SMTP_PORT', (int) envOrDefault('SMTP_PORT', '587'));
define('SMTP_USER', envOrDefault('SMTP_USER', ''));
define('SMTP_PASS', envOrDefault('SMTP_PASS', ''));
define('SMTP_ENCRYPTION', strtolower(envOrDefault('SMTP_ENCRYPTION', 'tls'))); // tls, ssl, or none
define('SMTP_TIMEOUT', (int) envOrDefault('SMTP_TIMEOUT', '15'));
?>