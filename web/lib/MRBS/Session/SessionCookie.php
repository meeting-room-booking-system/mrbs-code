<?php
declare(strict_types=1);
namespace MRBS\Session;

use MRBS\DB\DBException;
use MRBS\SessionHandler\Cookie;
use MRBS\SessionHandler\SessionHandlerCookie;
use SessionHandler;
use function MRBS\_tbl;
use function MRBS\db;
use function MRBS\get_cookie_path;

/**
 * Manage sessions via cookies stored in the client browser.
 */
class SessionCookie extends SessionPhp
{
  // The secret that MRBS used to be distributed with.  Because it is public it is ignored.
  private const OLD_DEFAULT_SECRET = "This isn't a very good secret!";
  private const SECRET_VARIABLE = 'session_cookie_secret';


  public function __construct()
  {
    global $auth;

    // We have to use output buffering to ensure that the cookies are set before any other output is sent.
    ob_start();

    // Delete old-style cookies
    if (!empty($_COOKIE) && isset($_COOKIE["UserName"]))
    {
      setcookie('UserName', '', time()-42000, get_cookie_path());
    }

    // Set the session lifetime
    $this->lifetime = $auth['session_cookie']['session_expire_time'] ?? 0;

    parent::__construct();
  }


  protected function getSessionHandler() : SessionHandlerCookie
  {
    global $auth;

    // Set the session handler
    return new SessionHandlerCookie(
      self::getSecret(),
      $auth['session_cookie']['hash_algorithm'],
      $auth['session_cookie']['include_ip']
    );
  }


  /**
   * Get the secret used to sign session cookies.  This is the configured one, if there is one,
   * or else a random one which is generated when first needed and kept in the database.
   */
  private static function getSecret() : string
  {
    global $auth;

    $secret = $auth['session_cookie']['secret'] ?? '';
    if (($secret !== '') && ($secret !== self::OLD_DEFAULT_SECRET))
    {
      return $secret;
    }

    if (false === ($secret = self::getStoredSecret()))
    {
      try
      {
        $sql = "INSERT INTO " . _tbl('variables') . " (variable_name, variable_content)
                     VALUES (:variable_name, :variable_content)";
        db()->command($sql, array(
            ':variable_name' => self::SECRET_VARIABLE,
            ':variable_content' => bin2hex(random_bytes(32))
          ));
      }
      catch (DBException $e)
      {
        // Another request has probably just stored one, in which case we'll use that
      }

      // Read it back, so that concurrent requests all use the same one
      if (false === ($secret = self::getStoredSecret()))
      {
        throw new \Exception('Could not store a session cookie secret');
      }
    }

    return $secret;
  }


  /**
   * @return false|string The secret, or false if none has been stored
   */
  private static function getStoredSecret()
  {
    $sql = "SELECT variable_content
              FROM " . _tbl('variables') . "
             WHERE variable_name=:variable_name
             LIMIT 1";
    $result = db()->query_scalar_non_bool($sql, array(':variable_name' => self::SECRET_VARIABLE));

    return (is_string($result) && ($result !== '')) ? $result : false;
  }


  public function init(int $lifetime) : void
  {
    $old_session_id = session_id();
    parent::init($lifetime);
    $new_session_id = session_id();
    SessionHandlerCookie::updateExpiry($new_session_id, ($lifetime === 0) ? 0 : time() + $lifetime);
    // Not entirely sure why this is necessary, but the old session data cookie is sometimes not deleted.
    if (($old_session_id !== '') && ($old_session_id !== $new_session_id))
    {
      Cookie::delete($old_session_id);
    }
  }

}
