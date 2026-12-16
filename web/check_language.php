<?php
declare(strict_types=1);
namespace MRBS;

use LogicException;
use MRBS\Form\ElementFieldset;
use MRBS\Form\ElementP;
use MRBS\Form\FieldInputCheckbox;
use MRBS\Form\FieldInputSubmit;
use MRBS\Form\FieldSelect;
use MRBS\Form\Form;
use RuntimeException;

require "defaultincludes.inc";


function get_fieldset_intro() : ElementFieldset
{
  $fieldset = new ElementFieldset();
  $fieldset->addElement((new ElementP())->setText(get_vocab(
    'lang_checker_intro',
    ['lang' => Language::DEFAULT_LOCALE])));

  return $fieldset;
}


function get_fieldset_languages(array $options, array $selections, bool $update, bool $dry_run) : ElementFieldset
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

  $field = new FieldInputCheckbox();
  $field->setLabel(get_vocab('dry_run'))
        ->setControlAttribute('name', 'dry_run')
        ->setChecked($dry_run);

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


function print_form(array $lang_options, array $lang_selections, bool $update, bool $dry_run) : void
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
           ->addElement(get_fieldset_languages($lang_options, $lang_selections, $update, $dry_run))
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


function print_update_summary(array $added, array $removed, array $duplicates) : void
{
  foreach (['duplicates', 'removed', 'added'] as $var)
  {
    echo "<p>" . escape_html(get_vocab("{$var}_summary", ['n' => count($$var)])) . "</p>\n";

    if (count($$var) > 0)
    {
      echo "<ul>\n";
      foreach ($$var as $value)
      {
        echo "<li>" . escape_html($value) . "</li>\n";
      }
      echo "</ul>\n";
    }
  }
}


/**
 * Check whether a line starts a statement.
 *
 * @return false|string The key of the statement, or false if the line does not start a statement.
 */
function is_statement_start(string $line)
{
  $pattern_start = '/^\$vocab\[(?|"([^"]+)"|\'([^\']+)\')]/';
  return (preg_match($pattern_start, $line, $matches)) ? $matches[1] : false;
}


/**
 * Check whether a line ends a statement.
 */
function is_statement_end(string $line) : bool
{
  $pattern_end = '/;\s*(?:(?:#|\/\/).*)?$/';
  return (bool) preg_match($pattern_end, $line);
}


/**
 * Read a language file and parse it into an array of statements and a list of duplicate tokens.
 *
 * @return array{statements: array{string, string}, duplicates: string[]}
 */
function get_language(string $lang) : array
{
  $filename = Language::getMrbsLangPath($lang);
  if (false === ($handle = fopen($filename, 'r')))
  {
    throw new Exception("Unable to open file $filename for reading");
  }

  $statements = [];
  $duplicate_tokens = [];

  // Cycle through the file, line by line, assembling the statements, which can consist of one or more lines.
  while (false !== ($line = fgets($handle)))
  {
    // Of we've started a statement, append this line to it.
    if (isset($statement))
    {
      $statement .= $line;
    }
    // Otherwise, if this is the start of a new statement, make this line the first line and remember the token.
    elseif (false !== ($token = is_statement_start($line)))
    {
      $statement = $line;
    }

    // And if this line is also the end of a statement, close it off and add it to the array.
    if (isset($statement) && is_statement_end($line))
    {
      if (array_key_exists($token, $statements))
      {
        $duplicate_tokens[] = $token;
      }
      $statements[$token] = $statement;
      unset($statement);
    }
  }

  fclose($handle);

  return ['statements' => $statements, 'duplicates' => $duplicate_tokens];
}


/**
 * A wrapper around `fwrite()` that only writes if $stream is set.
 *
 * @param resource|null $stream
 * @return int|false
 */
function write($stream, string $data)
{
  return (isset($stream)) ? fwrite($stream, $data) : 0;
}


/**
 * Go through the language file and update it, adding any missing statements and removing any obsolete ones.
 *
 * @param string $lang
 * @param bool $dry_run If set, don't actually write anything to the file.
 * @throws RuntimeException
 */
function update_lang(string $lang, bool $dry_run) : void
{
  static $ref_language;

  if (!isset($ref_language))
  {
    // Get the reference language
    list('statements' => $ref_statements, 'duplicates' => $ref_duplicates) = get_language(Language::DEFAULT_LOCALE);

    if (count($ref_duplicates) !== 0)
    {
      echo "<p>\n";
      echo get_vocab(
        'ref_duplicate_tokens',
        ['lang' => escape_html(Language::DEFAULT_LOCALE), 'n' => count($ref_duplicates)]
      );
      echo "</p>";
      echo "<ul>\n";
      foreach ($ref_duplicates as $token)
      {
        echo "<li>" . escape_html($token) . "</li>\n";
      }
      echo "</ul>\n";
    }
  }

  $new_suffix = '.new';
  $old_suffix = '.old';

  // Regenerate the reference keys (we'll remove elements from the array as we read through the target language)
  $ref_keys = array_keys($ref_statements);

  // Get the statements for the target language
  list('statements' => $target_statements, 'duplicates' => $target_duplicates) = get_language($lang);
  $target_keys = array_keys($target_statements);

  // Work out which tokens are missing from the target language
  $missing_keys = array_diff($ref_keys, $target_keys);
  // Work out which tokens are present in the target language but not in the reference language
  $extra_keys = array_diff($target_keys, $ref_keys);

  $filename = Language::getMrbsLangPath($lang);
  if (false === ($in_handle = fopen($filename, 'r')))
  {
    throw new RuntimeException("Unable to open file $filename for reading");
  }
  if ($dry_run)
  {
    $out_handle = null;
  }
  elseif (false === ($out_handle = fopen($filename . $new_suffix, 'w')))
  {
    throw new RuntimeException("Unable to open file $filename$new_suffix for writing");
  }

  $added = [];
  $removed = [];

  while (false !== ($line = fgets($in_handle)))
  {
    // If it's not the start of a statement (eg a comment or whitespace), write it to the output file and continue
    if (false === ($token = is_statement_start($line)))
    {
      write($out_handle, $line);
      continue;
    }

    // If this is one of the extra keys, then ignore it.
    if (in_array($token, $extra_keys))
    {
      $removed[] = $token;
    }
    else
    {
      while ((null !== ($ref_key = array_shift($ref_keys))) &&
             ($ref_key !== $token) &&
             in_array($ref_key, $missing_keys))
      {
        $added[] = $ref_key;
        write($out_handle, $ref_statements[$ref_key]);
      }
      write($out_handle, $target_statements[$token]);
    }
    // Advance to the end of the statement
    while (!is_statement_end($line))
    {
      if (false === ($line = fgets($in_handle)))
      {
        // Probably due to a syntax error in the target file
        throw new RuntimeException("Unexpected end of file '$filename'");
      }
    }
  }

  // We've got to the end of the target file.  Any keys left in $ref_keys will be missing keys.
  foreach ($ref_keys as $ref_key)
  {
    $added[] = $ref_key;
    write($out_handle, $ref_statements[$ref_key]);
  }

  // Close the file handles
  fclose($in_handle);
  if (isset($out_handle))
  {
    fclose($out_handle);
  }

  // Rename the files
  if (!$dry_run)
  {
    if (!rename($filename, $filename . $old_suffix))
    {
      throw new RuntimeException("Failed to rename $filename to $filename$old_suffix");
    }
    if (!rename($filename . $new_suffix, $filename))
    {
      throw new RuntimeException("Failed to rename $filename$new_suffix to $$filename");
    }
  }

  // Internal sanity checks
  if (count($added) !== count($missing_keys))
  {
    throw new LogicException("Internal error: added and missing keys lists have different lengths");
  }
  if (count($removed) !== count($extra_keys))
  {
    throw new LogicException("Internal error: removed and extra keys lists have different lengths");
  }

  print_update_summary($added, $removed, $target_duplicates);
}


/**
 * Check a language file for missing and untranslated keys.
 */
function check_lang(string $lang) : void
{
  static $reference;

  if (!isset($reference))
  {
    $reference = Language::getInstance()->loadVocab(Language::DEFAULT_LOCALE, true);
  }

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

$submit = get_form_var('submit', 'string', '', INPUT_POST);
$update = get_form_var('update', 'bool', false, INPUT_POST);
$dry_run = get_form_var('dry_run', 'bool', false, INPUT_POST);

// Check the CSRF token if the form has been submitted
if (!empty($submit))
{
  Form::checkToken();
}

// Check the user is authorised for this page ...
checkAuthorised(this_page());

// ... and also check they are specifically allowed to use this page
$mrbs_user = session()->getCurrentUser();
if (!isset($mrbs_user) || !in_array($mrbs_user->username, $auth['check_language_users']))
{
  showAccessDenied();
  exit;
}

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
print_form($lang_options, $lang_selections, $update, $dry_run);

if (!empty($submit))
{
  foreach ($lang_selections as $lang)
  {
    echo "<h2>" . get_vocab('checking_lang', ['lang' => escape_html($lang)]) . "</h2>";

    if ($update)
    {
      if ($dry_run)
      {
        echo "<h3>" . get_vocab('dry_run') . "</h3>";
      }
      try
      {
        update_lang($lang, $dry_run);
      }
      catch (RuntimeException $e)
      {
        echo "<p>" . escape_html($e->getMessage()) . "</p>";
      }
    }

    check_lang($lang);
  }
}

print_footer();
