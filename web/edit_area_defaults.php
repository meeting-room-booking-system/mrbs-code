<?php
declare(strict_types=1);
namespace MRBS;

use MRBS\Form\ElementFieldset;
use MRBS\Form\FieldInputSubmit;
use MRBS\Form\FieldSelect;
use MRBS\Form\Form;

require "defaultincludes.inc";

Form::checkToken(true);
checkAuthorised(this_page());

$error = get_form_var('error', 'string');
$updated = get_form_var('updated', 'string');

print_header();

echo '<h2>' . get_vocab('new_area_defaults') . "</h2>\n";
if ($updated)
{
  echo '<p class="success">' . get_vocab('area_defaults_saved') . "</p>\n";
}
if ($error)
{
  echo '<p class="error">' . escape_html(get_vocab($error)) . "</p>\n";
}
echo '<p>' . get_vocab('area_defaults_description') . "</p>\n";

$areas = get_area_names(true);
if (empty($areas))
{
  echo '<p>' . get_vocab('noareas') . "</p>\n";
}
else
{
  $form = new Form(Form::METHOD_POST);
  $form->setAttributes([
    'id' => 'edit_area_defaults',
    'class' => 'standard',
    'action' => multisite('edit_area_defaults_handler.php')
  ]);

  $fieldset = new ElementFieldset();
  $fieldset->addLegend(get_vocab('area_defaults_template'));

  $field = new FieldSelect();
  $field->setLabel(get_vocab('source_area'))
        ->setControlAttributes(['name' => 'source_area', 'required' => true])
        ->addSelectOptions($areas, null, true);
  $fieldset->addElement($field);

  $submit = new FieldInputSubmit();
  $submit->setControlAttributes([
    'name' => 'action',
    'value' => get_vocab('copy_area_defaults'),
    'class' => 'submit'
  ]);
  $fieldset->addElement($submit);
  $form->addElement($fieldset);
  $form->render();
}

$reset_form = new Form(Form::METHOD_POST);
$reset_form->setAttributes([
  'class' => 'standard',
  'action' => multisite('edit_area_defaults_handler.php')
])->addHiddenInput('action', 'reset');
$reset = new FieldInputSubmit();
$reset->setControlAttributes([
  'value' => get_vocab('reset_area_defaults'),
  'class' => 'submit'
]);
$reset_form->addElement($reset);
$reset_form->render();

print_footer();
