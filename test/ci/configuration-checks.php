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

$original_show_timeline = $show_timeline;
$show_timeline = false;
$without_timeline = get_ui_dynamic_assets_cache_key();
$show_timeline = true;
if (get_ui_dynamic_assets_cache_key() === $without_timeline)
{
  throw new \RuntimeException('Changing the current-time line did not change the dynamic asset cache key');
}
$show_timeline = $original_show_timeline;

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

require MRBS_ROOT . '/areadefaults.inc.php';
require MRBS_ROOT . '/internalconfig.inc.php';

$check_area = function ($condition, string $message) : void {
  if (!$condition)
  {
    throw new \RuntimeException($message);
  }
};

$original_area_template = get_ui_config_variable(UI_AREA_DEFAULTS_VARIABLE);
$source_id = null;
$copy_id = null;
try
{
  delete_ui_config_variable(UI_AREA_DEFAULTS_VARIABLE);
  $area_defaults['timezone'] = 'Europe/London';
  $area_defaults['resolution'] = 900;
  $area_defaults['confirmation_enabled'] = true;
  $force_resolution = true;
  load_ui_area_defaults();

  $error = '';
  $source_id = mrbsAddArea('CI NULL Area Defaults Source', $error);
  $check_area((bool) $source_id, "Could not create source area: $error");
  db()->command(
    "UPDATE " . _tbl('area') . "
        SET timezone=NULL, resolution=1800, enable_periods=0,
            confirmation_enabled=NULL, periods=?
      WHERE id=?",
    ['["Morning","Afternoon"]', $source_id]
  );
  $raw = db()->query(
    "SELECT timezone, confirmation_enabled FROM " . _tbl('area') . " WHERE id=?",
    [$source_id]
  )->next_row_keyed();
  $check_area($raw['timezone'] === null && $raw['confirmation_enabled'] === null,
              'Source values are not SQL NULL');

  $template = get_ui_area_template(get_area_details($source_id));
  $check_area($template['timezone'] === 'Europe/London', 'NULL timezone was not resolved');
  $check_area($template['confirmation_enabled'] === true, 'NULL boolean was not resolved');
  $check_area($template['resolution'] === 900, 'Forced resolution was not resolved');
  $check_area($template['periods'] === ['Morning', 'Afternoon'], 'Periods were not decoded');
  save_ui_config_variable(UI_AREA_DEFAULTS_VARIABLE, $template);
  load_ui_area_defaults();

  $copy_id = mrbsAddArea('CI NULL Area Defaults Copy', $error);
  $check_area((bool) $copy_id, "Could not create copied area: $error");
  $copy = get_area_details($copy_id);
  $check_area($copy['timezone'] === 'Europe/London', 'Copied timezone is incorrect');
  $check_area((int) $copy['confirmation_enabled'] === 1, 'Copied NULL boolean became false');
  $check_area((int) $copy['resolution'] === 900, 'Copied resolution ignored force_resolution');
  $check_area(json_decode($copy['periods'], true) === ['Morning', 'Afternoon'], 'Copied periods are incorrect');

  save_ui_config_variable(UI_AREA_DEFAULTS_VARIABLE, [
    'timezone' => 'America/New_York',
    'resolution' => 3600,
    'confirmation_enabled' => false,
    'periods' => null
  ]);
  load_ui_area_defaults();
  $check_area($new_area_defaults['confirmation_enabled'] === false, 'False template value was lost');
  $check_area($new_area_defaults['periods'] === $area_defaults['periods'],
              'Legacy NULL template did not use configured fallback');
  get_area_settings($source_id);
  $check_area($resolution === 900, 'Template changed existing forced resolution');
  $check_area($confirmation_enabled === true, 'Template changed existing NULL boolean');
  $check_area($timezone === 'Europe/London', 'Template changed existing NULL timezone');
  mrbs_default_timezone_set();
  $check_area(date_default_timezone_get() === 'Europe/London', 'Template changed system timezone');
  $check_area(strpos(some_area_predicate('confirmation_enabled'), 'IS NULL') !== false,
              'Template changed NULL boolean predicate');

  db()->command("UPDATE " . _tbl('area') . " SET enable_periods=1, periods=NULL WHERE id=?", [$source_id]);
  $periods_template = get_ui_area_template(get_area_details($source_id));
  $check_area((int) $periods_template['resolution'] === 1800, 'Forced resolution changed a periods area');
  $check_area($periods_template['periods'] === $area_defaults['periods'],
              'NULL periods did not use configured fallback');
}
finally
{
  foreach ([$copy_id, $source_id] as $id)
  {
    if ($id)
    {
      db()->command("DELETE FROM " . _tbl('area') . " WHERE id=?", [$id]);
    }
  }
  if ($original_area_template === null)
  {
    delete_ui_config_variable(UI_AREA_DEFAULTS_VARIABLE);
  }
  else
  {
    save_ui_config_variable(UI_AREA_DEFAULTS_VARIABLE, $original_area_template);
  }
}

echo "Configuration checks passed\n";
