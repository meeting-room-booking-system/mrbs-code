<?php
declare(strict_types=1);
namespace MRBS;

use MRBS\Form\Form;

require "defaultincludes.inc";

Form::checkToken();
checkAuthorised(this_page());

$action = get_form_var('action', 'string');
if ($action === 'reset')
{
  delete_ui_config_variable(UI_AREA_DEFAULTS_VARIABLE);
  location_header('edit_area_defaults.php?updated=1');
  exit;
}

$source_area = get_form_var('source_area', 'int');
if (!isset($source_area) || ($source_area < 1))
{
  location_header('edit_area_defaults.php?error=invalid_area');
  exit;
}

$area_details = get_area_details($source_area);
if (!isset($area_details))
{
  location_header('edit_area_defaults.php?error=invalid_area');
  exit;
}

$settings = [];
foreach (array_keys($area_defaults) as $name)
{
  if (!array_key_exists($name, $area_details))
  {
    continue;
  }

  $value = $area_details[$name];
  if (($name === 'periods') && is_string($value))
  {
    $value = json_decode($value, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($value))
    {
      throw new \UnexpectedValueException('Invalid periods data in the selected area.');
    }
  }
  $settings[$name] = $value;
}

save_ui_config_variable(UI_AREA_DEFAULTS_VARIABLE, $settings);
location_header('edit_area_defaults.php?updated=1');
