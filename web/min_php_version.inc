<?php
declare(strict_types=1);
namespace MRBS;

define ('MRBS_MIN_PHP_VERSION', '7.2.5');

// Check PHP version before including code that might not be supported.
if (!function_exists('version_compare') || version_compare(PHP_VERSION, MRBS_MIN_PHP_VERSION) < 0)
{
  die("MRBS requires PHP " . MRBS_MIN_PHP_VERSION . " or above.   This server is running version " . PHP_VERSION . ".");
}
