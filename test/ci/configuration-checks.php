<?php
declare(strict_types=1);
namespace MRBS;

define('MRBS_ROOT', getcwd());
define('MRBS_MIN_PHP_VERSION', '7.2.5');
require MRBS_ROOT . '/lib/autoload.inc';
require MRBS_ROOT . '/systemdefaults.inc.php';
require MRBS_ROOT . '/config.inc.php';
require MRBS_ROOT . '/site_config.inc';
require MRBS_ROOT . '/functions_global.inc';
require MRBS_ROOT . '/functions.inc';
require MRBS_ROOT . '/dbsys.inc';
require MRBS_ROOT . '/config_settings.inc';
require MRBS_ROOT . '/theme.inc';

$original = get_ui_config_variable(UI_CONFIG_VARIABLE);
try
{
  save_ui_config_variable(UI_CONFIG_VARIABLE, ['timezone' => 'America/New_York']);
  load_ui_config_settings();
  $timezone = 'Europe/London';

  ob_start();
  require MRBS_ROOT . '/css/mrbs-mail.css.php';
  ob_end_clean();

  if ($timezone !== 'Europe/London')
  {
    throw new \RuntimeException('HTML email CSS changed the active area timezone');
  }
}
finally
{
  if ($original === null)
  {
    delete_ui_config_variable(UI_CONFIG_VARIABLE);
  }
  else
  {
    save_ui_config_variable(UI_CONFIG_VARIABLE, $original);
  }
}

echo "Configuration checks passed\n";
