<?php
declare(strict_types=1);
namespace MRBS;

const UI_CONFIG_VARIABLE = 'mrbs_ui_config';
const UI_AREA_DEFAULTS_VARIABLE = 'mrbs_ui_area_defaults';


function get_ui_config_variable(string $name) : ?array
{
  if (!db()->table_exists(_tbl('variables')))
  {
    return null;
  }

  $sql = "SELECT variable_content
            FROM " . _tbl('variables') . "
           WHERE variable_name=?";
  $res = db()->query($sql, [$name]);

  if ($res->count() == 0)
  {
    return null;
  }

  $content = $res->next_row()[0];
  $value = json_decode($content, true);

  if (json_last_error() !== JSON_ERROR_NONE || !is_array($value))
  {
    throw new \UnexpectedValueException("Invalid JSON in the MRBS configuration setting '$name'.");
  }

  return $value;
}


function save_ui_config_variable(string $name, array $value) : void
{
  if (!db()->table_exists(_tbl('variables')))
  {
    throw new \RuntimeException('The MRBS variables table does not exist. Upgrade the database before saving settings.');
  }

  $content = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  if ($content === false)
  {
    throw new \UnexpectedValueException('The MRBS configuration settings could not be encoded as JSON.');
  }

  $sql = "SELECT id
            FROM " . _tbl('variables') . "
           WHERE variable_name=?";
  $res = db()->query($sql, [$name]);

  if ($res->count() > 0)
  {
    $sql = "UPDATE " . _tbl('variables') . "
               SET variable_content=?
             WHERE variable_name=?";
    db()->command($sql, [$content, $name]);
  }
  else
  {
    $sql = "INSERT INTO " . _tbl('variables') . " (variable_name, variable_content)
                 VALUES (?, ?)";
    db()->command($sql, [$name, $content]);
  }
}


function delete_ui_config_variable(string $name) : void
{
  if (!db()->table_exists(_tbl('variables')))
  {
    return;
  }

  $sql = "DELETE FROM " . _tbl('variables') . "
           WHERE variable_name=?";
  db()->command($sql, [$name]);
}


function get_ui_dynamic_assets_cache_key() : string
{
  $setting_names = [
    'display_mincals',
    'display_mincals_above',
    'mincals_week_numbers',
    'weekstarts',
    'timezone',
    'autoscroll',
    'show_timeline',
    'url_base',
    'default_language_tokens'
  ];
  $settings = [];
  foreach ($setting_names as $name)
  {
    $settings[$name] = $GLOBALS[$name] ?? null;
  }

  return hash('sha256', serialize($settings));
}


function load_ui_config_settings() : void
{
  global $mrbs_ui_config_settings;

  $settings = get_ui_config_variable(UI_CONFIG_VARIABLE) ?? [];
  $allowed = [
    'timezone',
    'mrbs_admin',
    'mrbs_admin_email',
    'mrbs_company',
    'url_base',
    'default_language_tokens',
    'weekstarts',
    'default_view',
    'default_view_all',
    'display_mincals',
    'display_mincals_above',
    'mincals_week_numbers',
    'view_week_number',
    'show_slot_endtime',
    'show_timeline',
    'display_timezone',
    'style_weekends',
    'autoscroll',
    'monthly_view_entries_details',
    'always_offer_view_all',
    'prevent_booking_on_holidays',
    'prevent_booking_on_weekends',
    'min_booking_date_enabled',
    'min_booking_date',
    'max_booking_date_enabled',
    'max_booking_date',
    'mail_settings',
    'smtp_settings'
  ];

  foreach ($settings as $name => $value)
  {
    if (!in_array($name, $allowed, true))
    {
      throw new \UnexpectedValueException("Unknown MRBS configuration setting '$name'.");
    }

    if (in_array($name, ['mail_settings', 'smtp_settings'], true))
    {
      if (!is_array($value))
      {
        throw new \UnexpectedValueException("Invalid value for MRBS configuration setting '$name'.");
      }
      $GLOBALS[$name] = array_replace_recursive($GLOBALS[$name] ?? [], $value);
    }
    else
    {
      $GLOBALS[$name] = $value;
    }
  }

  // Use PHP's configured timezone as the initial value so that an admin can
  // reach the configuration page and set the MRBS timezone there.
  if (!isset($GLOBALS['timezone']))
  {
    $GLOBALS['timezone'] = date_default_timezone_get();
  }

  $mrbs_ui_config_settings = $settings;
}


function load_ui_area_defaults() : void
{
  global $area_defaults, $new_area_defaults;

  $settings = get_ui_config_variable(UI_AREA_DEFAULTS_VARIABLE);
  $new_area_defaults = $area_defaults;
  if (!isset($settings))
  {
    return;
  }

  foreach ($settings as $name => $value)
  {
    if (!array_key_exists($name, $area_defaults))
    {
      throw new \UnexpectedValueException("Unknown MRBS area default '$name'.");
    }
  }

  foreach ($settings as $name => $value)
  {
    if ($value !== null)
    {
      $new_area_defaults[$name] = $value;
    }
  }
}


function get_ui_area_template(array $area_details) : array
{
  global $area_defaults;

  if (isset($area_details['periods']) && is_string($area_details['periods']))
  {
    $area_details['periods'] = json_decode($area_details['periods'], true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($area_details['periods']))
    {
      throw new \UnexpectedValueException('Invalid periods data in the selected area.');
    }
  }

  return array_intersect_key(clean_area_row($area_details), $area_defaults);
}


function save_ui_config_settings(array $settings) : void
{
  $current = get_ui_config_variable(UI_CONFIG_VARIABLE) ?? [];
  save_ui_config_variable(UI_CONFIG_VARIABLE, array_replace_recursive($current, $settings));
}
