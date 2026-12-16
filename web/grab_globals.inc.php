<?php
declare(strict_types=1);
namespace MRBS;

// +---------------------------------------------------------------------------+
// | Meeting Room Booking System.
// +---------------------------------------------------------------------------+
// | Grabs the names and values of the $_POST and $_GET variables.
// |---------------------------------------------------------------------------+
// | This library grabs the names and values of the variables sent or posted to
// | a script in the $_POST and $_GET variables.
// | It does the same work for other external variables used in MRBS.
// | USE : This file should be included in all files where external variables
// |       are used, preferably before other included files.
// | :WARNING: thierry_bo 030216: if any new external variable is used,
// |           it must also be added here.
// +---------------------------------------------------------------------------+
// | @author    Original Authors : PhpMyAdmin project.
// +---------------------------------------------------------------------------+


/**
 * Get a form variable.
 *
 * @param string $var The variable name.
 * @param 'bool'|'decimal'|'float'|'int'|'string'|'url_local'|'url_remote' $var_type The variable type. Can be
 * - 'bool'
 * - 'decimal'
 * - 'float'
 * - 'int'
 * - 'string'
 * - 'url_local' The value must be a valid URL, and must be local to the server.  If it's not, then NULL is returned.
 * Useful for preventing open redirects.
 * - 'url_remote' The value must be a valid URL, and must *not* be local to the server.  If it's not, then NULL is
 * returned.  Useful for preventing server
 * side request forgery (SSRF) attacks.
 *
 * Arrays of these types are also supported by enclosing the types in square brackets, eg '[int]'.  For backwards
 * compatibility 'array' is also supported and is equivalent to '[string]'.
 * @param $default mixed The default value for the variable.
 * @param int|null $source If set, then restrict the search to this source.  Can be INPUT_GET or INPUT_POST.
 * @return array|bool|float|int|mixed|string|null
 */
function get_form_var(string $var, string $var_type='string', $default=null, ?int $source=null)
{
  // We use some functions from here
  require_once "functions.inc";

  global $cli_params, $allow_cli, $get, $post;

  // For backwards compatibility
  if ($var_type == 'array')
  {
    $var_type = '[string]';
  }

  // Checkboxes return null if not set, so we want them to be converted to false below
  if (($var_type == 'bool'))
  {
    $default = (bool) $default;
  }

  // Parse $var_type
  list('element_type' => $element_type, 'is_array' => $is_array) = parse_var_type($var_type);

  // Get the command line arguments if any (and we're allowed to),
  // otherwise get the POST variables
  if ($allow_cli && (!empty($cli_params) && isset($cli_params[$var])))
  {
    $result = $cli_params[$var];
  }
  else if ((!isset($source) || ($source === INPUT_POST)) &&
           (!empty($post) && isset($post[$var])))
  {
    $result = $post[$var];
  }

  // Then get the GET variables
  if ((!isset($source) || ($source === INPUT_GET)) &&
      (!empty($get) && isset($get[$var])))
  {
    $result = $get[$var];
  }

  // Clean up the result
  if ($is_array)
  {
    if (isset($result))
    {
      $result = (array) $result;
      foreach ($result as $key => $value)
      {
        $result[$key] = clean_value($value, $element_type);
      }
    }
  }
  elseif (isset($result))
  {
    $result = clean_value($result, $element_type);
  }

  // Set the default value if the result is null.  Do this after cleaning up the result, because that may
  // result in a null value.
  if (!isset($result))
  {
    if ($is_array)
    {
      $result = isset($default) ? (array)$default : [];
    }
    else
    {
      $result = $default;
    }
  }

  return $result;
}


// Get the type that should be used with get_form_var() for
// a field which is a member of the array returned by get_field_info()
function get_form_var_type(array $field) : string
{
  // "Level" is an exception because we've forced the value to be a string
  // so that it can be used in an associative array
  if ($field['name'] == 'level')
  {
    return 'string';
  }

  switch($field['nature'])
  {
    case 'character':
      $type = 'string';
      break;
    case 'integer':
      // Smallints and tinyints are considered to be booleans
      $type = (isset($field['length']) && ($field['length'] <= 2)) ? 'bool' : 'int';
      break;
    case 'real':
      $type = 'float';
      break;
    // We can only really deal with the types above at the moment
    default:
      $type = 'string';
      break;
  }
  return $type;
}


function clean_value($value, string $element_type)
{
  // Checkboxes return null if not set, so we want them to be converted to false below
  if (($element_type !== 'bool') && ($value === null))
  {
    return null;
  }

  switch ($element_type)
  {
    case 'bool':
      $value = (bool) $value;
      break;
    case 'decimal':
      // This isn't a very good sanitisation as it will let through thousands separators and
      // also multiple decimal points.  It needs to be improved, but care needs to be taken
      // over, for example, whether a comma should be allowed for a decimal point.  So for
      // the moment it errs on the side of letting through too much.
      $value = filter_var($value, FILTER_SANITIZE_NUMBER_FLOAT,
        FILTER_FLAG_ALLOW_FRACTION | FILTER_FLAG_ALLOW_THOUSAND);
      if ($value === '')
      {
        $value = null;
      }
      break;
    case 'float':
      $value = ($value === '') ? null : floatval($value);
      break;
    case 'int':
      $value = ($value === '') ? null : intval($value);
      break;
    case 'url_local':
      $value = url_validate_local($value);
      break;
    case 'url_remote':
      $value = url_validate_remote($value);
      break;
    default:
      break;
  }

  return $value;
}


function parse_var_type(string $var_type) : array
{
  if (false === preg_match('/^\[(.*)]$/', $var_type, $matches))
  {
    throw new \Exception("preg_match() failed");
  }

  $is_array = (isset($matches[1]));
  $element_type = $matches[1] ?? $var_type;

  // Validate
  if (!in_array($element_type, ['bool', 'decimal', 'float', 'int', 'string', 'url_local', 'url_remote']))
  {
    throw new \InvalidArgumentException("Invalid argument '$var_type'");
  }

  return [
    'element_type' => $element_type,
    'is_array' => $is_array,
  ];
}


// Check that the WordPress files haven't already been included (and therefore
// that $_POST and $_GET haven't already been tampered with).
if (defined('ABSPATH'))  // standard test for WordPress
{
  die('MRBS internal error: Wordpress files have already been included.');
}

// Unfortunately, in WordPress all $_GET, $_POST, $_COOKIE and $_SERVER superglobals are
// slashed, regardless of the setting of magic_quotes.   So if we are using the
// WordPress authentication and session schemes then this will happen when the WordPress
// files are included.  To get round this we take a local copy of $_GET and $_POST
// before the WordPress files are included.   (There's no need to do this with $_SERVER
// because we process $_SERVER when this file is included and we make sure that the
// WordPress files haven't already been included).  For more details of the problem see
// https://wordpress.org/support/topic/wp-automatically-escaping-get-and-post-etc-globals and
// https://core.trac.wordpress.org/ticket/18322

// Take clean copies of $_GET, $_POST and $_SERVER  before WordPress alters them
// ($_COOKIE isn't a problem because if we are using WordPress auth and session then
// we won't be using $_COOKIE).

$get = $_GET;
$post = $_POST;
$server = $_SERVER;

// If we're operating from the command line then build
// an associative array of the command line parameters
// (assumes they're in the form 'parameter=value')
if (!empty($argc))
{
  $cli_params = array();
  for ($i=1; $i<$argc; $i++)
  {
    parse_str($argv[$i], $param);
    $cli_params = array_merge($cli_params, $param);
  }
}

