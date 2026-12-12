<?php
declare(strict_types=1);
namespace MRBS;

use MRBS\Form\ElementFieldset;
use MRBS\Form\ElementP;
use MRBS\Form\FieldDiv;
use MRBS\Form\FieldInputSubmit;
use MRBS\Form\FieldSelect;
use MRBS\Form\Form;

require "defaultincludes.inc";


function get_fieldset_intro() : ElementFieldset
{
  $fieldset = new ElementFieldset();
  $fieldset->addElement((new ElementP())->setText(get_vocab('lang_checker_intro')));

  return $fieldset;
}


function get_fieldset_languages(array $options, $selections) : ElementFieldset
{
  $fieldset = new ElementFieldset();

  $field = new FieldSelect();
  $field->setAttributes([
            'class' => 'multiline',
            'id' => 'lang'
          ])
        ->setLabel(get_vocab('select_languages'))
        ->setControlAttributes([
            'name' => 'langs[]',
            'multiple' => true,
            'size' => '5'
          ])
        ->addSelectOptions($options, $selections);

  $fieldset->addElement($field);

  return $fieldset;
}


function get_fieldset_submit() : ElementFieldset
{
  $fieldset = new ElementFieldset();
  $submit = new FieldInputSubmit();
  $submit->setControlAttributes([
            'class' => 'default_action',
            'name' => 'submit',
            'value' => get_vocab('go')
          ]);
  $fieldset->addElement($submit);

  return $fieldset;
}


function print_form(array $lang_options, array $lang_selections) : void
{
  $form = new Form(Form::METHOD_POST);
  $form->setAttributes([
           'class' => 'standard',
           'id' => 'check_language_form',
           'action' => multisite(this_page())
         ]);
  $fieldset = new ElementFieldset();
  $fieldset->addLegend(get_vocab('language_file_checker'))
           ->addElement(get_fieldset_intro())
           ->addElement(get_fieldset_languages($lang_options, $lang_selections))
           ->addElement(get_fieldset_submit());
  $form->addElement($fieldset)
       ->render();
}


function check_langs(array $langs) : void
{
  foreach ($langs as $lang)
  {
    echo "<h2>" . get_vocab('checking_lang', ['lang' => escape_html($lang)]) . "</h2>";
  }
}

// Check the user is authorised for this page
checkAuthorised(this_page());

$submit = get_form_var('submit', 'string', '', INPUT_POST);
$lang_options = Language::getMrbsLangs();
$lang_selections = get_form_var('langs', '[string]', [], INPUT_POST);
// Validate the input, eliminating any languages that are not in the options array
$lang_selections = array_intersect($lang_options, $lang_selections);

print_header();
print_form($lang_options, $lang_selections);

if (!empty($submit))
{
  check_langs($lang_selections);
}

print_footer();
