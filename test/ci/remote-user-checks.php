<?php
// Checks the 'remote_user' session scheme and authentication type.  Does not need a database:
//   docker exec -i CONTAINER php < test/ci/remote-user-checks.php
namespace MRBS;

use MRBS\Auth\AuthRemoteUser;
use MRBS\Session\SessionRemoteUser;

define('MRBS_ROOT', getcwd());
define('MRBS_MIN_PHP_VERSION', '7.2.5');
require MRBS_ROOT . '/lib/autoload.inc';
require MRBS_ROOT . '/functions_global.inc';
require MRBS_ROOT . '/systemdefaults.inc.php';
require MRBS_ROOT . '/functions.inc';
require MRBS_ROOT . '/mrbs_auth.inc';

function check($condition, $message)
{
  if (!$condition)
  {
    throw new \RuntimeException($message);
  }
}

// Gets the current user without starting a session, which needs a database
function current_user() : ?User
{
  $class = new \ReflectionClass(SessionRemoteUser::class);
  return $class->newInstanceWithoutConstructor()->getCurrentUser();
}

global $auth, $server, $max_level;

// The default configuration reads REMOTE_USER, and treats a missing or empty value as no user
$auth['session'] = 'remote_user';
$auth['type'] = 'none';
$auth['admin'] = ['boss'];
$server = ['HTTP_X_FORWARDED_USER' => 'mallory'];
check(SessionRemoteUser::getRemoteUsername() === null, 'Only REMOTE_USER must be read by default');
foreach ([null, '', ['alice']] as $value)
{
  $server = ['REMOTE_USER' => $value];
  check(SessionRemoteUser::getRemoteUsername() === null, 'An invalid username must be ignored: ' . var_export($value, true));
  check(current_user() === null, 'An invalid username must not log in: ' . var_export($value, true));
}
$server = ['REMOTE_USER' => 'alice'];
$user = current_user();
check(isset($user) && ($user->username === 'alice') && ($user->level === 1), 'REMOTE_USER must log in');
$server = ['REMOTE_USER' => 'boss'];
check(current_user()->level === $max_level, '$auth["admin"] must still work');

// The username variable can be configured
$auth['remote_user']['username_var'] = 'HTTP_X_FORWARDED_USER';
$server = ['REMOTE_USER' => 'alice'];
check(SessionRemoteUser::getRemoteUsername() === null, 'Only the configured username variable must be read');
$server = ['HTTP_X_FORWARDED_USER' => 'proxied'];
check(SessionRemoteUser::getRemoteUsername() === 'proxied', 'The configured username variable must be read');
$server = ['HTTP_X_FORWARDED_USER' => ''];
check(current_user() === null, 'An empty configured username must not log in');

// The 'remote_user' type takes the details of the current user from server variables
$auth['type'] = 'remote_user';
$auth['remote_user']['display_name_var'] = 'HTTP_X_FORWARDED_NAME';
$auth['remote_user']['email_var'] = 'HTTP_X_FORWARDED_EMAIL';
$auth['remote_user']['groups_var'] = 'HTTP_X_FORWARDED_GROUPS';
$auth['remote_user']['admin_groups'] = ['mrbs-admins'];
$remote_user = new AuthRemoteUser();

$server = [
  'HTTP_X_FORWARDED_USER'   => 'carol',
  'HTTP_X_FORWARDED_NAME'   => 'Carol Example',
  'HTTP_X_FORWARDED_EMAIL'  => 'carol@example.com',
  'HTTP_X_FORWARDED_GROUPS' => 'staff, mrbs-admins',
];
$user = $remote_user->getUserFresh('carol');
check($user->display_name === 'Carol Example', 'The display name must be read');
check($user->email === 'carol@example.com', 'The email must be read');
check($user->level === $max_level, 'A member of an admin group must be an admin');

// Only the current user's details are known
$user = $remote_user->getUserFresh('dave');
check(($user->display_name === 'dave') && ($user->email === 'dave') && ($user->level === 1),
      "Another user must not get the current user's details");

// Group names must match exactly
foreach (['staff', 'mrbs-admins-x', 'x-mrbs-admins', 'MRBS-ADMINS', 'mrbs', 'staff;mrbs-admins', ''] as $groups)
{
  $server['HTTP_X_FORWARDED_GROUPS'] = $groups;
  check($remote_user->getUserFresh('carol')->level === 1, "'$groups' must not give admin rights");
}
unset($server['HTTP_X_FORWARDED_GROUPS']);
check($remote_user->getUserFresh('carol')->level === 1, 'No groups must not give admin rights');

// The separator can be configured
$auth['remote_user']['groups_separator'] = ';';
$server['HTTP_X_FORWARDED_GROUPS'] = 'staff;mrbs-admins';
check($remote_user->getUserFresh('carol')->level === $max_level, 'The configured separator must be used');
$server['HTTP_X_FORWARDED_GROUPS'] = 'staff,mrbs-admins';
check($remote_user->getUserFresh('carol')->level === 1, 'The default separator must not be used');

// Without admin groups, $auth['admin'] still works
$auth['remote_user']['admin_groups'] = [];
$server['HTTP_X_FORWARDED_GROUPS'] = 'mrbs-admins';
check($remote_user->getUserFresh('carol')->level === 1, 'No admin groups must not give admin rights');
$server['HTTP_X_FORWARDED_USER'] = 'boss';
check($remote_user->getUserFresh('boss')->level === $max_level, '$auth["admin"] must still work with groups');

// An email that isn't a single valid address falls back to the default
foreach (['a@example.com, b@example.org', 'a@example.com>, <b@example.org', 'not an address'] as $email)
{
  $server['HTTP_X_FORWARDED_EMAIL'] = $email;
  check($remote_user->getUserFresh('boss')->email === 'boss', "The email '$email' must not be used");
}

// Missing details fall back to the defaults
$server = ['HTTP_X_FORWARDED_USER' => 'erin', 'HTTP_X_FORWARDED_NAME' => '', 'HTTP_X_FORWARDED_EMAIL' => ''];
$user = $remote_user->getUserFresh('erin');
check(($user->display_name === 'erin') && ($user->email === 'erin'), 'Missing details must fall back to the defaults');

// Only the current user is valid
check($remote_user->validateUser('erin', null) === 'erin', 'The current user must be valid');
check($remote_user->validateUser('frank', null) === false, 'Another user must not be valid');
$server = [];
check($remote_user->validateUser('', null) === false, 'No user must be valid without a username');
check($remote_user->validateUser(null, null) === false, 'No user must be valid without a username');

echo "Remote user checks passed\n";
