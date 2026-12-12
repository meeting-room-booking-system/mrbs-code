<?php
declare(strict_types=1);
namespace MRBS;

use MRBS\Form\ElementFieldset;
use MRBS\Form\ElementP;
use MRBS\Form\FieldInputSubmit;
use MRBS\Form\FieldSelect;
use MRBS\Form\Form;

require "defaultincludes.inc";


function get_fieldset_languages() : ElementFieldset
{
  $fieldset = new ElementFieldset();
  $fieldset->addLegend(get_vocab('language_file_checker'));

  $field = new FieldSelect();
  $field->setAttributes([
            'class' => 'multiline',
            'id' => 'lang'
          ])
        ->setLabel(get_vocab('select_languages'))
        ->setControlAttributes([
            'name' => 'langs',
            'multiple' => true,
            'size' => '5'
          ])
        ->addSelectOptions(Language::getMrbsLangs());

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


function print_form() : void
{
  $form = new Form(Form::METHOD_POST);
  $form->setAttributes([
           'class' => 'standard',
           'id' => 'check_language_form',
           'action' => multisite(this_page())
         ])
       ->addElement(get_fieldset_languages())
       ->addElement(get_fieldset_submit())
       ->render();
}


// Check the user is authorised for this page
checkAuthorised(this_page());

print_header();
print_form();
print_footer();
