<?php
declare(strict_types=1);
namespace MRBS;

require_once "../min_php_version.inc";
require_once "../systemdefaults.inc.php";
require_once "../config.inc.php";
require_once "../site_config.inc";
require_once "../functions.inc";
require_once "../dbsys.inc";
require_once "../config_settings.inc";
load_ui_config_settings();
require_once "../theme.inc";

http_headers(array("Content-type: text/css"),
             60*30);  // 30 minute cache expiry
?>

.screenonly, .banner, div.minicalendars.formed,
nav:not(.main_calendar):not(.arrow):not(.location):not(.view) {
  display: none;
}

nav.arrow, nav.view {
  visibility: hidden;
}

td.new a, a.new_booking img { display: none; }

.dwm_main :not(tbody) th {
  color: <?php echo $header_font_color_print ?>;
}

.dwm_main th a:link {
  color: <?php echo $anchor_link_color_header_print ?>;
}

<?php
// redefine table and cell border colours so that they are visible in the print view
// (in the screen view the boundaries are visible due to the different background colours)
?>

table.dwm_main {
  border-width: 1px 0 1px 1px;
  border-color: <?php echo $main_table_border_color_print ?>;
}

.dwm_main td,
.dwm_main tbody th {
  box-shadow: 0 -1px 0 <?php echo $main_table_body_h_border_color_print ?>;
}



<?php
// In the month view, get rid of horizontal and vertical scrollbars.   Make
// horizontal overflow hidden and allow the table cell to grow to accommodate
// vertical overflow.
?>

div.cell_container {
  min-height: 100px;
  height: auto;
}

div.cell_header {
  min-height: 1.4em;
  height: 1.4em;
  max-height: 1.4em;
}

div.booking_list {
  overflow: hidden;
  max-height: none;
}

div.booking_list div {
  box-sizing: border-box;
}


<?php
// Generate the rules to give the colour coding by booking type in the day/week/month views
// and the colour key
foreach ($color_types as $type => $col)
{
  echo "div.$type a, div.$type {outline: 2px solid $col; outline-offset: -2px}\n";
}

// hide DataTable buttons in print
?>

div.dt-buttons, .dt-search, .dt-length, .dt-info, .dt-paging {
  display: none;
}

.ui-resizable-handle {
  display: none;
}
