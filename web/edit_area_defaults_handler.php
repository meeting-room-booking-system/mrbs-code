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

save_ui_config_variable(UI_AREA_DEFAULTS_VARIABLE, get_ui_area_template($area_details));
location_header('edit_area_defaults.php?updated=1');
