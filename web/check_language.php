<?php
declare(strict_types=1);
namespace MRBS;

use MRBS\Form\ElementFieldset;
use MRBS\Form\ElementP;
use MRBS\Form\FieldInputCheckbox;
use MRBS\Form\FieldInputSubmit;
use MRBS\Form\FieldSelect;
use MRBS\Form\Form;

require "defaultincludes.inc";


function get_fieldset_intro() : ElementFieldset
{
  $fieldset = new ElementFieldset();
  $fieldset->addElement((new ElementP())->setText(get_vocab(
    'lang_checker_intro',
    ['lang' => Language::DEFAULT_LOCALE])));

  return $fieldset;
}


function get_fieldset_languages(array $options, array $selections, bool $update) : ElementFieldset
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
            'required' => true,
            'placeholder' => get_vocab('select_languages'),
            'size' => '5'
          ])
        ->addSelectOptions($options, $selections);

  $fieldset->addElement($field);

  $field = new FieldInputCheckbox();
  $field->setLabel(get_vocab('update_files'))
        ->setControlAttribute('name', 'update')
        ->setChecked($update);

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


function print_form(array $lang_options, array $lang_selections, bool $update) : void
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
           ->addElement(get_fieldset_languages($lang_options, $lang_selections, $update))
           ->addElement(get_fieldset_submit());
  $form->addElement($fieldset)
       ->render();
}


function print_summary(array $n) : void
{
  $n['translated'] = $n['total'] - ($n['missing'] + $n['not_translated']);
  $keys = ['translated', 'not_translated', 'missing', 'total'];
  echo '<table class="language_summary">'. "\n";
  echo "<tbody>\n";

  foreach ($keys as $tag)
  {
    echo "<tr>\n";
    echo "<th>" . escape_html(get_vocab($tag)) . "</th><td>" . $n[$tag] . "</td>\n";
    echo "</tr>\n";
  }

  echo "</tbody>\n";
  echo "</table>\n";
}


function check_langs(array $langs) : void
{
  $reference = Language::getInstance()->loadVocab(Language::DEFAULT_LOCALE, true);

  foreach ($langs as $lang)
  {
    echo "<h2>" . get_vocab('checking_lang', ['lang' => escape_html($lang)]) . "</h2>";
    $vocab = Language::getInstance()->loadVocab($lang, true);
    $n = [
      'total' => 0,
      'missing' => 0,
      'not_translated' => 0
    ];
    echo '<table class="language">' . "\n";
    echo "<thead>\n";
    echo "<tr>\n";
    foreach (['problem', 'key', 'value'] as $tag)
    {
      echo "<th>" . escape_html(get_vocab($tag)) . "</th>\n";
    }
    echo "</tr>\n";
    echo "</thead>\n";

    echo "<tbody>\n";
    foreach ($reference as $key => $value)
    {
      unset($problem);
      $n['total']++;
      if (!isset($vocab[$key]))
      {
        $n['missing']++;
        $problem = 'missing';
      }
      elseif (($vocab[$key] === $value) && ($value !== ''))
      {
        $n['not_translated']++;
        $problem = 'not_translated';
      }
      if (isset($problem))
      {
        echo "<tr><td>" . escape_html(get_vocab($problem)) . "</td><td>" . escape_html($key) . "</td><td>" . escape_html($value) . "</td></tr>\n";
      }
    }
    echo "</tbody>\n";
    echo "</table>\n";
    // Add a summary
    print_summary($n);
  }
}

$submit = get_form_var('submit', 'string', '', INPUT_POST);
$update = get_form_var('update', 'bool', false, INPUT_POST);

// Check the CSRF token if the form has been submitted
if (!empty($submit))
{
  Form::checkToken();
}

// Check the user is authorised for this page
checkAuthorised(this_page());

$lang_options = Language::getMrbsLangs();
// Remove the default language from the options
if (false !== ($offset = array_search(Language::DEFAULT_LOCALE, $lang_options)))
{
  array_splice($lang_options, $offset, 1);
}
$lang_selections = get_form_var('langs', '[string]', [], INPUT_POST);
// Validate the input, eliminating any languages that are not in the options array
$lang_selections = array_intersect($lang_options, $lang_selections);

print_header();
print_form($lang_options, $lang_selections, $update);

if (!empty($submit))
{
  check_langs($lang_selections);
}

print_footer();
