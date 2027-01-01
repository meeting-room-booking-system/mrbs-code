<?php
declare(strict_types=1);
namespace MRBS\Auth;

use MRBS\Session\SessionRemoteUser;
use MRBS\User;
use function MRBS\validate_email;

/**
 * For use when the user has already been authenticated by the web server or by a trusted
 * reverse proxy, which passes the user's details to MRBS in server variables.  The details are
 * read on each request and are not stored.
 *
 * Must have `$auth['session']` set to 'remote_user'.  See AUTHENTICATION.md for the configuration.
 */
class AuthRemoteUser extends Auth
{

  public function __construct()
  {
    $this->checkSessionMatchesType();
  }


  public function validateUser(
    #[\SensitiveParameter]
    ?string $user,
    #[\SensitiveParameter]
    ?string $pass)
  {
    // Not used by the 'remote_user' session scheme, but only the current user is valid
    $current_username = SessionRemoteUser::getRemoteUsername();

    if (isset($current_username) && ($current_username === $user))
    {
      return $user;
    }

    return false;
  }


  public function getUserFresh(string $username) : ?User
  {
    global $max_level;

    $user = parent::getUserFresh($username);

    // We only know the details of the current user
    if ($username !== SessionRemoteUser::getRemoteUsername())
    {
      return $user;
    }

    $display_name = self::getVar('display_name_var');
    if (isset($display_name))
    {
      $user->display_name = $display_name;
    }

    // Only use a single valid address, so that a free-text value can't add recipients
    $email = self::getVar('email_var');
    if (isset($email) && validate_email($email))
    {
      $user->email = $email;
    }

    if ($this->isAdmin())
    {
      $user->level = $max_level;
    }

    return $user;
  }


  // Checks whether any of the current user's groups is one of $auth['remote_user']['admin_groups'].
  // Group names must match exactly.
  private function isAdmin() : bool
  {
    global $auth;

    if (empty($auth['remote_user']['admin_groups']))
    {
      return false;
    }

    $groups = self::getVar('groups_var');
    if (!isset($groups))
    {
      return false;
    }

    $separator = $auth['remote_user']['groups_separator'] ?? ',';
    $groups = ($separator === '') ? [$groups] : explode($separator, $groups);

    foreach ($groups as $group)
    {
      $group = trim($group);
      if (($group !== '') && in_array($group, (array) $auth['remote_user']['admin_groups'], true))
      {
        return true;
      }
    }

    return false;
  }


  // Gets the value of the server variable named by $auth['remote_user'][$key], or null if
  // it is not configured, not set or empty.
  private static function getVar(string $key) : ?string
  {
    global $auth, $server;

    if (!isset($auth['remote_user'][$key]))
    {
      return null;
    }

    $value = $server[$auth['remote_user'][$key]] ?? null;

    return (is_string($value) && ($value !== '')) ? $value : null;
  }

}
