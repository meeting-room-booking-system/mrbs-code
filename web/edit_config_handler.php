<?php
declare(strict_types=1);
namespace MRBS;

use Email\Parse;
use MRBS\Form\Form;
use MRBS\Intl\Locale;

require "defaultincludes.inc";

Form::checkToken();
checkAuthorised(this_page());

$action = get_form_var('action', 'string');
if ($action === 'reset')
{
  delete_ui_config_variable(UI_CONFIG_VARIABLE);
  location_header('edit_config.php?updated=1');
  exit;
}

$timezone = get_form_var('timezone', 'string');
$mrbs_admin = trim((string) (get_form_var('mrbs_admin', 'string') ?? ''));
$mrbs_admin_email = trim((string) (get_form_var('mrbs_admin_email', 'string') ?? ''));
$mrbs_company = trim((string) (get_form_var('mrbs_company', 'string') ?? ''));
$new_url_base = trim((string) (get_form_var('url_base', 'string') ?? ''));
$new_default_language = trim((string) (get_form_var('default_language_tokens', 'string') ?? ''));
$default_view = get_form_var('default_view', 'string');
$weekstarts = get_form_var('weekstarts', 'int');
$min_booking_date_enabled = (get_form_var('min_booking_date_enabled', 'string') === '1');
$min_booking_date = trim((string) (get_form_var('min_booking_date', 'string') ?? ''));
$max_booking_date_enabled = (get_form_var('max_booking_date_enabled', 'string') === '1');
$max_booking_date = trim((string) (get_form_var('max_booking_date', 'string') ?? ''));
$mail_backend = get_form_var('mail_backend', 'string');
$mail_from = trim((string) (get_form_var('mail_from', 'string') ?? ''));
$mail_recipients = trim((string) (get_form_var('mail_recipients', 'string') ?? ''));
$smtp_host = trim((string) (get_form_var('smtp_host', 'string') ?? ''));
$smtp_port = get_form_var('smtp_port', 'int');
$smtp_secure = get_form_var('smtp_secure', 'string');
$smtp_username = trim((string) (get_form_var('smtp_username', 'string') ?? ''));
$smtp_auth = (get_form_var('smtp_auth', 'string') === '1');

$invalid_fields = [];
if ($new_url_base !== '')
{
  $url_parts = parse_url($new_url_base);
  if ((filter_var($new_url_base, FILTER_VALIDATE_URL) === false) ||
      ($url_parts === false) ||
      !in_array(strtolower($url_parts['scheme'] ?? ''), ['http', 'https'], true) ||
      empty($url_parts['host']) ||
      isset($url_parts['user']) || isset($url_parts['pass']) ||
      isset($url_parts['query']) || isset($url_parts['fragment']))
  {
    $invalid_fields[] = 'url_base';
  }
}
if (($new_default_language !== '') &&
    !Locale::lookup(Language::getMrbsLangs(), $new_default_language))
{
  $invalid_fields[] = 'default_language_tokens';
}
if (!in_array($timezone, \DateTimeZone::listIdentifiers(\DateTimeZone::ALL_WITH_BC), true))
{
  $invalid_fields[] = 'timezone';
}
if (!in_array($default_view, ['day', 'week', 'month'], true))
{
  $invalid_fields[] = 'default_view';
}
if (!in_array(get_form_var('monthly_view_entries_details', 'string'), ['description', 'slot', 'both'], true))
{
  $invalid_fields[] = 'monthly_view_entries_details';
}
if (!isset($weekstarts) || ($weekstarts < 0) || ($weekstarts > 6))
{
  $invalid_fields[] = 'weekstarts';
}
foreach ([
  'min_booking_date' => [$min_booking_date_enabled, $min_booking_date],
  'max_booking_date' => [$max_booking_date_enabled, $max_booking_date]
] as $field_name => [$enabled, $date])
{
  $date_parts = [];
  if ($enabled &&
      ((preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $date_parts) !== 1) ||
       !checkdate((int) $date_parts[2], (int) $date_parts[3], (int) $date_parts[1])))
  {
    $invalid_fields[] = $field_name;
  }
}
if ($min_booking_date_enabled &&
    $max_booking_date_enabled &&
    ($min_booking_date > $max_booking_date))
{
  $invalid_fields[] = 'min_booking_date';
  $invalid_fields[] = 'max_booking_date';
}
if (!in_array($mail_backend, ['mail', 'sendmail', 'smtp', 'qmail'], true))
{
  $invalid_fields[] = 'mail_backend';
}
if (!in_array($smtp_secure, ['', 'tls', 'ssl'], true))
{
  $invalid_fields[] = 'smtp_secure';
}
if (!isset($smtp_port) || ($smtp_port < 1) || ($smtp_port > 65535))
{
  $invalid_fields[] = 'smtp_port';
}
foreach ([
  'mrbs_admin_email' => $mrbs_admin_email,
  'mail_from' => $mail_from,
  'mail_recipients' => $mail_recipients
] as $field_name => $address_string)
{
  if ($address_string === '')
  {
    if ($field_name === 'mail_from')
    {
      $invalid_fields[] = $field_name;
    }
    continue;
  }

  $parsed_addresses = (new Parse())->parseMultiple($address_string);
  if (!$parsed_addresses->success || empty($parsed_addresses->emailAddresses))
  {
    $invalid_fields[] = $field_name;
  }
  elseif ($field_name === 'mail_recipients')
  {
    $addresses = array_map(function ($address) {
      return trim($address->originalAddress);
    }, $parsed_addresses->emailAddresses);
    $mail_recipients = implode(', ', array_unique($addresses));
  }
}

if (!empty($invalid_fields))
{
  $query = http_build_query([
    'error' => 'invalid_configuration',
    'fields' => implode(',', $invalid_fields)
  ]);
  location_header('edit_config.php?' . $query);
  exit;
}

$settings = [
  'timezone' => $timezone,
  'mrbs_admin' => $mrbs_admin,
  'mrbs_admin_email' => $mrbs_admin_email,
  'mrbs_company' => $mrbs_company,
  'url_base' => ($new_url_base === '') ? null : $new_url_base,
  'default_language_tokens' => $new_default_language,
  'default_view' => $default_view,
  'weekstarts' => $weekstarts,
  'default_view_all' => (get_form_var('default_view_all', 'string') === '1'),
  'display_mincals' => (get_form_var('display_mincals', 'string') === '1'),
  'display_mincals_above' => (get_form_var('display_mincals_above', 'string') === '1'),
  'mincals_week_numbers' => (get_form_var('mincals_week_numbers', 'string') === '1'),
  'view_week_number' => (get_form_var('view_week_number', 'string') === '1'),
  'show_slot_endtime' => (get_form_var('show_slot_endtime', 'string') === '1'),
  'show_timeline' => (get_form_var('show_timeline', 'string') === '1'),
  'display_timezone' => (get_form_var('display_timezone', 'string') === '1'),
  'style_weekends' => (get_form_var('style_weekends', 'string') === '1'),
  'autoscroll' => (get_form_var('autoscroll', 'string') === '1'),
  'monthly_view_entries_details' => get_form_var('monthly_view_entries_details', 'string'),
  'always_offer_view_all' => (get_form_var('always_offer_view_all', 'string') === '1'),
  'prevent_booking_on_holidays' => (get_form_var('prevent_booking_on_holidays', 'string') === '1'),
  'prevent_booking_on_weekends' => (get_form_var('prevent_booking_on_weekends', 'string') === '1'),
  'min_booking_date_enabled' => $min_booking_date_enabled,
  'min_booking_date' => $min_booking_date,
  'max_booking_date_enabled' => $max_booking_date_enabled,
  'max_booking_date' => $max_booking_date,
  'mail_settings' => [
    'admin_backend' => $mail_backend,
    'from' => $mail_from,
    'recipients' => $mail_recipients,
    'details' => (get_form_var('mail_details', 'string') === '1'),
    'html' => (get_form_var('mail_html', 'string') === '1'),
    'icalendar' => (get_form_var('mail_icalendar', 'string') === '1'),
    'admin_on_bookings' => (get_form_var('mail_admin_on_bookings', 'string') === '1'),
    'area_admin_on_bookings' => (get_form_var('mail_area_admin_on_bookings', 'string') === '1'),
    'room_admin_on_bookings' => (get_form_var('mail_room_admin_on_bookings', 'string') === '1'),
    'booker' => (get_form_var('mail_booker', 'string') === '1'),
    'book_admin_on_approval' => (get_form_var('mail_book_admin_on_approval', 'string') === '1'),
    'on_new' => (get_form_var('mail_on_new', 'string') === '1'),
    'on_change' => (get_form_var('mail_on_change', 'string') === '1'),
    'on_delete' => (get_form_var('mail_on_delete', 'string') === '1')
  ],
  'smtp_settings' => [
    'host' => $smtp_host,
    'port' => $smtp_port,
    'secure' => $smtp_secure,
    'auth' => $smtp_auth,
    'username' => $smtp_username
  ]
];

save_ui_config_settings($settings);
location_header('edit_config.php?updated=1');
