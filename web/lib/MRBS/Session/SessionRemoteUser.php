<?php
declare(strict_types=1);
namespace MRBS\Session;

use MRBS\Form\Form;
use MRBS\User;
use function MRBS\auth;

/**
 * Get user identity/password using the REMOTE_USER environment variable. Both identity and password
 * equal the value of REMOTE_USER.
 *
 * If you want to read the username from a different server variable, for example a header
 * set by a trusted reverse proxy, set in config.inc.php:
 *
 *     $auth['remote_user']['username_var'] = 'HTTP_X_FORWARDED_USER';
 *
 * To use this session scheme, set in config.inc.php:
 *
 *     $auth['session'] = 'remote_user';
 *     $auth['type'] = 'none';
 *
 * If you want to display a login link, set in config.inc.php:
 *
 *     $auth['remote_user']['login_link'] = '/login/link.html';
 *
 * If you want to display a logout link, set in config.inc.php:
 *
 *     $auth['remote_user']['logout_link'] = '/logout/link.html';
 */
class SessionRemoteUser extends SessionWithLogin
{

  // User is expected to already be authenticated by the web server, so do nothing
  public function authGet(?string $target_url=null, ?string $returl=null, ?string $error=null, bool $raw=false) : void
  {
  }


  public function getCurrentUser() : ?User
  {
    $username = self::getRemoteUsername();

    return (isset($username)) ? auth()->getUser($username) : parent::getCurrentUser();
  }


  /**
   * Gets the username from the configured server variable.
   *
   * @return string|null the username, or null if the variable is missing, not a string or empty
   */
  public static function getRemoteUsername() : ?string
  {
    global $auth, $server;

    $var = $auth['remote_user']['username_var'] ?? 'REMOTE_USER';

    if ((!isset($server[$var])) ||
        (!is_string($server[$var])) ||
        ($server[$var] === ''))
    {
      return null;
    }

    return $server[$var];
  }


  public function getLogonFormParams() : ?array
  {
    global $auth;

    if (isset($auth['remote_user']['login_link']))
    {
      return array(
          'action' => $auth['remote_user']['login_link'],
          'method' => Form::METHOD_GET,
        );
    }
    else
    {
      return null;
    }
  }


  public function getLogoffFormParams() : ?array
  {
    global $auth;

    if (isset($auth['remote_user']['logout_link']))
    {
      return array(
          'action' => $auth['remote_user']['logout_link'],
          'method' => Form::METHOD_GET
        );
    }
    else
    {
      return null;
    }
  }
}
