<?php
declare(strict_types=1);
namespace MRBS;

use MRBS\Form\ElementFieldset;
use MRBS\Form\ElementP;
use MRBS\Form\FieldInputCheckbox;
use MRBS\Form\FieldInputDate;
use MRBS\Form\FieldInputNumber;
use MRBS\Form\FieldInputPassword;
use MRBS\Form\FieldInputSubmit;
use MRBS\Form\FieldInputText;
use MRBS\Form\FieldSelect;
use MRBS\Form\Form;

require "defaultincludes.inc";

Form::checkToken(true);
checkAuthorised(this_page());

$error = get_form_var('error', 'string');
$invalid_fields = get_form_var('fields', 'string', '');
$updated = get_form_var('updated', 'string');

$context = [
  'view' => $view,
  'view_all' => $view_all,
  'year' => $year,
  'month' => $month,
  'day' => $day,
  'area' => $area ?? null,
  'room' => $room ?? null
];

print_header($context);

echo '<h2>' . get_vocab('system_configuration') . "</h2>\n";
if ($updated)
{
  echo '<p class="success">' . get_vocab('settings_saved') . "</p>\n";
}
if ($error)
{
  $message = get_vocab($error);
  if (($error === 'invalid_configuration') && ($invalid_fields !== ''))
  {
    $field_vocab = [
      'timezone' => 'configuration_system_timezone',
      'url_base' => 'configuration_base_url',
      'default_language_tokens' => 'configuration_default_language',
      'default_view' => 'default_view',
      'weekstarts' => 'week_starts',
      'min_booking_date' => 'min_booking_date',
      'max_booking_date' => 'max_booking_date',
      'mail_backend' => 'mail_backend',
      'smtp_secure' => 'smtp_encryption',
      'smtp_port' => 'smtp_port',
      'mrbs_admin_email' => 'administrator_email',
      'mail_from' => 'email_from',
      'mail_recipients' => 'email_recipients'
    ];
    $labels = [];
    foreach (explode(',', $invalid_fields) as $field_name)
    {
      if (isset($field_vocab[$field_name]))
      {
        $labels[] = get_vocab($field_vocab[$field_name]);
      }
    }
    if (!empty($labels))
    {
      $message .= ' (' . implode(', ', $labels) . ')';
    }
  }
  echo '<p class="error">' . escape_html($message) . "</p>\n";
}

echo '<p>' . get_vocab('configuration_intro') . "</p>\n";
echo '<p><a href="' . escape_html(multisite('edit_area_defaults.php')) . '">' .
     get_vocab('new_area_defaults') . "</a></p>\n";

$form = new Form(Form::METHOD_POST);
$form->setAttributes([
  'id' => 'edit_config',
  'class' => 'standard',
  'action' => multisite('edit_config_handler.php')
]);

$site_fieldset = new ElementFieldset();
$site_fieldset->addLegend(get_vocab('site_settings'));

$field = new FieldSelect();
$timezone_options = [];
foreach (\DateTimeZone::listIdentifiers(\DateTimeZone::ALL_WITH_BC) as $timezone_id)
{
  $timezone_options[$timezone_id] = $timezone_id;
}
if (!isset($timezone_options[$mrbs_ui_system_timezone]))
{
  $timezone_options[$mrbs_ui_system_timezone] = $mrbs_ui_system_timezone;
}
$field->setLabel(get_vocab('configuration_system_timezone'))
      ->setControlAttributes(['name' => 'timezone'])
      ->addSelectOptions($timezone_options, $mrbs_ui_system_timezone, true);
$site_fieldset->addElement($field);

$note = new ElementP();
$note->setText(get_vocab('configuration_system_timezone_help'));
$site_fieldset->addElement($note);

$field = new FieldInputText();
$field->setLabel(get_vocab('administrator_name'))
      ->setControlAttributes([
        'name' => 'mrbs_admin',
        'value' => $mrbs_admin
      ]);
$site_fieldset->addElement($field);

$field = new FieldInputText();
$field->setLabel(get_vocab('administrator_email'))
      ->setControlAttributes([
        'name' => 'mrbs_admin_email',
        'value' => $mrbs_admin_email
      ]);
$site_fieldset->addElement($field);

$field = new FieldInputText();
$field->setLabel(get_vocab('company_name'))
      ->setControlAttributes([
        'name' => 'mrbs_company',
        'value' => $mrbs_company
      ]);
$site_fieldset->addElement($field);

$field = new FieldInputText();
$field->setLabel(get_vocab('configuration_base_url'))
      ->setControlAttributes([
        'name' => 'url_base',
        'value' => $url_base ?? ''
      ]);
$site_fieldset->addElement($field);

$note = new ElementP();
$note->setText(get_vocab('configuration_base_url_help'));
$site_fieldset->addElement($note);

$languages = Language::getMrbsLangs();
$language_options = array_combine($languages, $languages);
if (($default_language_tokens ?? '') === '')
{
  $language_options = ['' => get_vocab('configuration_language_none')] + $language_options;
}
elseif (!isset($language_options[$default_language_tokens]))
{
  $language_options[$default_language_tokens] = $default_language_tokens;
}
$field = new FieldSelect();
$field->setLabel(get_vocab('configuration_default_language'))
      ->setControlAttributes(['name' => 'default_language_tokens'])
      ->addSelectOptions($language_options, $default_language_tokens ?? '', true);
$site_fieldset->addElement($field);

$note = new ElementP();
$note->setText(get_vocab('configuration_default_language_help'));
$site_fieldset->addElement($note);

$form->addElement($site_fieldset);

$calendar_fieldset = new ElementFieldset();
$calendar_fieldset->addLegend(get_vocab('calendar_defaults'));

$field = new FieldSelect();
$field->setLabel(get_vocab('default_view'))
      ->setControlAttributes(['name' => 'default_view'])
      ->addSelectOptions([
        'day' => get_vocab('nav_day'),
        'week' => get_vocab('nav_week'),
        'month' => get_vocab('nav_month')
      ], $default_view, true);
$calendar_fieldset->addElement($field);

$weekdays = [
  get_vocab('sunday'),
  get_vocab('monday'),
  get_vocab('tuesday'),
  get_vocab('wednesday'),
  get_vocab('thursday'),
  get_vocab('friday'),
  get_vocab('saturday')
];
$weekstart_options = [];
foreach ($weekdays as $day_number => $weekday)
{
  $weekstart_options[$day_number] = $weekday;
}
$field = new FieldSelect();
$field->setLabel(get_vocab('week_starts'))
      ->setControlAttributes(['name' => 'weekstarts'])
      ->addSelectOptions($weekstart_options, $weekstarts, true);
$calendar_fieldset->addElement($field);

$field = new FieldSelect();
$field->setLabel(get_vocab('monthly_view_entries_details'))
      ->setControlAttributes(['name' => 'monthly_view_entries_details'])
      ->addSelectOptions([
        'description' => get_vocab('monthly_description_only'),
        'slot' => get_vocab('monthly_time_only'),
        'both' => get_vocab('monthly_time_and_description')
      ], $monthly_view_entries_details, true);
$calendar_fieldset->addElement($field);

$field = new FieldInputCheckbox();
$field->setLabel(get_vocab('default_view_all'))
      ->setControlAttributes(['name' => 'default_view_all', 'value' => '1'])
      ->setControlChecked($default_view_all);
$calendar_fieldset->addElement($field);

$field = new FieldInputCheckbox();
$field->setLabel(get_vocab('display_mini_calendars'))
      ->setControlAttributes(['name' => 'display_mincals', 'value' => '1'])
      ->setControlChecked($display_mincals);
$calendar_fieldset->addElement($field);

$calendar_display_options = [
  'display_mincals_above' => ['display_mincals_above', $display_mincals_above],
  'mincals_week_numbers' => ['mincals_week_numbers', $mincals_week_numbers],
  'view_week_number' => ['view_week_number', $view_week_number],
  'show_slot_endtime' => ['show_slot_endtime', $show_slot_endtime],
  'show_timeline' => ['show_timeline', $show_timeline],
  'display_timezone' => ['display_timezone', $display_timezone],
  'style_weekends' => ['style_weekends', $style_weekends],
  'autoscroll' => ['autoscroll', $autoscroll],
  'always_offer_view_all' => ['always_offer_view_all', $always_offer_view_all]
];
foreach ($calendar_display_options as $setting => [$label, $checked])
{
  $field = new FieldInputCheckbox();
  $field->setLabel(get_vocab($label))
        ->setControlAttributes(['name' => $setting, 'value' => '1'])
        ->setControlChecked($checked);
  $calendar_fieldset->addElement($field);
}

$calendar_note = new ElementP();
$calendar_note->setText(get_vocab('calendar_display_help'));
$calendar_fieldset->addElement($calendar_note);

$form->addElement($calendar_fieldset);

$booking_policy_fieldset = new ElementFieldset();
$booking_policy_fieldset->addLegend(get_vocab('booking_policy_settings'));
$policy_note = new ElementP();
$policy_note->setText(get_vocab('booking_policy_help'));
$booking_policy_fieldset->addElement($policy_note);

$field = new FieldInputCheckbox();
$field->setLabel(get_vocab('min_booking_date_enabled'))
      ->setControlAttributes(['name' => 'min_booking_date_enabled', 'value' => '1'])
      ->setControlChecked($min_booking_date_enabled);
$booking_policy_fieldset->addElement($field);

$field = new FieldInputDate();
$field->setLabel(get_vocab('min_booking_date'))
      ->setControlAttributes([
        'name' => 'min_booking_date',
        'value' => $min_booking_date
      ]);
$booking_policy_fieldset->addElement($field);

$field = new FieldInputCheckbox();
$field->setLabel(get_vocab('max_booking_date_enabled'))
      ->setControlAttributes(['name' => 'max_booking_date_enabled', 'value' => '1'])
      ->setControlChecked($max_booking_date_enabled);
$booking_policy_fieldset->addElement($field);

$field = new FieldInputDate();
$field->setLabel(get_vocab('max_booking_date'))
      ->setControlAttributes([
        'name' => 'max_booking_date',
        'value' => $max_booking_date
      ]);
$booking_policy_fieldset->addElement($field);

foreach ([
  'prevent_booking_on_holidays' => ['prevent_booking_on_holidays', $prevent_booking_on_holidays],
  'prevent_booking_on_weekends' => ['prevent_booking_on_weekends', $prevent_booking_on_weekends]
] as $setting => [$label, $checked])
{
  $field = new FieldInputCheckbox();
  $field->setLabel(get_vocab($label))
        ->setControlAttributes(['name' => $setting, 'value' => '1'])
        ->setControlChecked($checked);
  $booking_policy_fieldset->addElement($field);
}

$form->addElement($booking_policy_fieldset);

$email_fieldset = new ElementFieldset();
$email_fieldset->addLegend(get_vocab('email_settings'));

$notification_fieldset = new ElementFieldset();
$notification_fieldset->addLegend(get_vocab('email_notifications'));
$email_note = new ElementP();
$email_note->setText(get_vocab('email_notifications_help'));
$notification_fieldset->addElement($email_note);

$who_fieldset = new ElementFieldset();
$who_fieldset->addLegend(get_vocab('email_who'));
$email_who_options = [
  'admin_on_bookings' => 'email_admin_on_bookings',
  'area_admin_on_bookings' => 'email_area_admin_on_bookings',
  'room_admin_on_bookings' => 'email_room_admin_on_bookings',
  'booker' => 'email_booker',
  'book_admin_on_approval' => 'email_book_admin_on_approval'
];
foreach ($email_who_options as $setting => $label)
{
  $field = new FieldInputCheckbox();
  $field->setLabel(get_vocab($label))
        ->setControlAttributes(['name' => 'mail_' . $setting, 'value' => '1'])
        ->setControlChecked($mail_settings[$setting]);
  $who_fieldset->addElement($field);
}

$field = new FieldInputText();
$field->setLabel(get_vocab('email_recipients'))
      ->setLabelAttribute('title', get_vocab('email_list_note'))
      ->setControlAttributes([
        'name' => 'mail_recipients',
        'value' => $mail_settings['recipients']
      ]);
$who_fieldset->addElement($field);
$notification_fieldset->addElement($who_fieldset);

$when_fieldset = new ElementFieldset();
$when_fieldset->addLegend(get_vocab('email_when'));
$email_when_options = [
  'on_new' => 'email_on_new',
  'on_change' => 'email_on_change',
  'on_delete' => 'email_on_delete'
];
foreach ($email_when_options as $setting => $label)
{
  $field = new FieldInputCheckbox();
  $field->setLabel(get_vocab($label))
        ->setControlAttributes(['name' => 'mail_' . $setting, 'value' => '1'])
        ->setControlChecked($mail_settings[$setting]);
  $when_fieldset->addElement($field);
}
$notification_fieldset->addElement($when_fieldset);
$email_fieldset->addElement($notification_fieldset);

$content_fieldset = new ElementFieldset();
$content_fieldset->addLegend(get_vocab('email_content'));
$email_note = new ElementP();
$email_note->setText(get_vocab('email_content_help'));
$content_fieldset->addElement($email_note);

$delivery_fieldset = new ElementFieldset();
$delivery_fieldset->addLegend(get_vocab('email_how'));
$email_note = new ElementP();
$email_note->setText(get_vocab('email_delivery_help'));
$delivery_fieldset->addElement($email_note);

$field = new FieldSelect();
$field->setLabel(get_vocab('mail_backend'))
      ->setControlAttributes(['name' => 'mail_backend'])
      ->addSelectOptions([
        'mail' => 'PHP mail()',
        'sendmail' => 'Sendmail',
        'smtp' => 'SMTP',
        'qmail' => 'Qmail'
      ], $mail_settings['admin_backend'], true);
$delivery_fieldset->addElement($field);

$field = new FieldInputText();
$field->setLabel(get_vocab('email_from'))
      ->setControlAttributes([
        'name' => 'mail_from',
        'value' => $mail_settings['from']
      ]);
$delivery_fieldset->addElement($field);

foreach ([
  'details' => 'email_details',
  'html' => 'email_html',
  'icalendar' => 'email_icalendar'
] as $setting => $label)
{
  $field = new FieldInputCheckbox();
  $field->setLabel(get_vocab($label))
        ->setControlAttributes(['name' => 'mail_' . $setting, 'value' => '1'])
        ->setControlChecked($mail_settings[$setting]);
  $content_fieldset->addElement($field);
}
$email_fieldset->addElement($content_fieldset);

$smtp_fieldset = new ElementFieldset();
$smtp_fieldset->addLegend(get_vocab('smtp_settings'));
$email_note = new ElementP();
$email_note->setText(get_vocab('smtp_password_in_config'));
$smtp_fieldset->addElement($email_note);

$field = new FieldInputText();
$field->setLabel(get_vocab('smtp_host'))
      ->setControlAttributes([
        'name' => 'smtp_host',
        'value' => $smtp_settings['host']
      ]);
$smtp_fieldset->addElement($field);

$field = new FieldInputNumber();
$field->setLabel(get_vocab('smtp_port'))
      ->setControlAttributes([
        'name' => 'smtp_port',
        'value' => $smtp_settings['port'],
        'min' => '1',
        'max' => '65535'
      ]);
$smtp_fieldset->addElement($field);

$field = new FieldSelect();
$field->setLabel(get_vocab('smtp_encryption'))
      ->setControlAttributes(['name' => 'smtp_secure'])
      ->addSelectOptions([
        '' => get_vocab('none'),
        'tls' => 'TLS',
        'ssl' => 'SSL'
      ], $smtp_settings['secure'], true);
$smtp_fieldset->addElement($field);

$field = new FieldInputCheckbox();
$field->setLabel(get_vocab('smtp_authentication'))
      ->setControlAttributes(['name' => 'smtp_auth', 'value' => '1'])
      ->setControlChecked($smtp_settings['auth']);
$smtp_fieldset->addElement($field);

$field = new FieldInputText();
$field->setLabel(get_vocab('smtp_username'))
      ->setControlAttributes([
        'name' => 'smtp_username',
        'value' => $smtp_settings['username']
      ]);
$smtp_fieldset->addElement($field);

$delivery_fieldset->addElement($smtp_fieldset);
$email_fieldset->addElement($delivery_fieldset);
$form->addElement($email_fieldset);

$buttons = new ElementFieldset();
$field = new FieldInputSubmit();
$field->setControlAttributes([
  'value' => get_vocab('save_settings'),
  'class' => 'submit'
]);
$buttons->addElement($field);
$form->addElement($buttons);
$form->render();

$reset_form = new Form(Form::METHOD_POST);
$reset_form->setAttributes([
  'class' => 'standard',
  'action' => multisite('edit_config_handler.php')
])->addHiddenInput('action', 'reset');
$reset = new FieldInputSubmit();
$reset->setControlAttributes([
  'value' => get_vocab('reset_settings'),
  'class' => 'submit'
]);
$reset_form->addElement($reset);
$reset_form->render();

print_footer();
