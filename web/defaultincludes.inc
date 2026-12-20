<?php
declare(strict_types=1);
namespace MRBS;

require_once 'min_php_version.inc';

define('MRBS_ROOT',     __DIR__);                   // Root of MRBS installation

// We use require for some files rather than require_once because the values that
// are assigned to variables will change depending on the context in which the file
// is called.

require_once 'lib/autoload.inc';
require_once 'grab_globals.inc.php';   // this must be included before mrbs_auth.inc (due to WordPress - see comment in file)
require_once 'systemdefaults.inc.php';
require_once 'areadefaults.inc.php';
require_once 'config.inc.php';
require_once 'site_config.inc';
require_once 'functions_global.inc';
require_once 'functions.inc';
require_once 'dbsys.inc';
require_once 'config_settings.inc';
load_ui_config_settings();
$mrbs_ui_system_timezone = $timezone;
require_once 'internalconfig.inc.php';
load_ui_area_defaults();
require_once 'theme.inc';
require_once 'mrbs_auth.inc';
require_once 'init.inc';
require_once 'upgrade.inc';
require 'standard_vars.inc.php';
