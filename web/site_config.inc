<?php
declare(strict_types=1);
namespace MRBS;

require_once 'grab_globals.inc.php';
require_once 'functions_global.inc';

global $multisite;

if ($multisite)
{
  $site = get_form_var('site', 'string', $default_site ?? '');
  if ($site !== '')
  {
    // The site name is used in a file path, so must not be able to lead outside the sites directory
    if (!is_valid_site_name($site))
    {
      http_response_code(403);
      exit;
    }
    $site_config = __DIR__ . "/sites/$site/config.inc.php";
    if (is_readable($site_config))
    {
      require_once $site_config;
    }
    else
    {
      http_response_code(403);
      exit;
    }
  }
}
