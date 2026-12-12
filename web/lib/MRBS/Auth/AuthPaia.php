<?php
namespace MRBS\Auth;

use MRBS\User;

// start TUBHH modification
/*
 * Authentication scheme for the Patrons Account Information API (PAIA)
 * See https://gbv.github.io/paia/paia.html
 *
 * To use this authentication scheme set the following in config.inc.php:
 *
 * $auth["type"]           = "paia";
 *
 * // Set your server without trailing slash
 * $auth["paia"]["host"]   = "https://paia.gbv.de/DE-830";
 *
 * // Format of the user name / display name. Placeholders: #NAME and #BARCODE.
 * // The resulting string is the MRBS user name (stored in sessions and as
 * // creator of entries), so DO NOT CHANGE it when productive with reservations.
 * // #BARCODE must be contained, otherwise admin detection and e-mail lookup
 * // cannot map the MRBS user name back to the library card number.
 * $auth["paia"]["format"] = "#NAME (#BARCODE)";
 *
 * // (Deny user groups access; for example allow reservation only for faculty
 * // members and deny it for external users)
 * $auth["paia"]["restrict"] = array(29, 30, 31, 32, 33, 39, 40, 42, 43, 44, 45, 48, 49, 60, 80);
 *
 * // Optional: request timeout in seconds (default 10)
 * $auth["paia"]["timeout"] = 10;
 *
 * // Admins are given by library card number (as entered in the login form)
 * $auth["admin"][]        = "08300173390";
 *
 * Only works with the default session type ($auth["session"] = "php"),
 * because patron data is kept in $_SESSION["data"].
 *
 * Written against the MRBS 1.11+ Auth API (validateUser(), getUserFresh(),
 * getDefaultLevel()). The only abstract method is validateUser(); everything
 * else overrides the defaults in MRBS\Auth\Auth.
 */
class AuthPaia extends Auth
{
  /**
   * Checks whether the username/password pair is valid.
   *
   * Authenticates against PAIA (POST /auth/login), fetches the patron data
   * (GET /core/{patron}) and stores the relevant parts in $_SESSION["data"].
   *
   * @param string|null $user  The library card number (usually 11-12 digits)
   * @param string|null $pass  The password
   *
   * @return string|false  The MRBS user name (formatted display name) or false
   */
  public function validateUser($user, $pass)
  {
    $user = isset($user) ? trim($user) : '';
    $pass = isset($pass) ? $pass : '';

    if ($user === '' || $pass === '')
    {
      return false;
    }

    // Check if user is banned; this check is apart from PAIA
    // (and also used by the checkin addon); added 2021-11-08
    // https://collaborating.tuhh.de/tub/dd/applications/mrbs/-/tree/master/web/addons
    if (file_exists('addons/checkin/ban_check.inc.php'))
    {
      include_once 'addons/checkin/ban_check.inc.php';
      if (function_exists('is_user_banned') && (is_user_banned($user) === true))
      {
        return false;
      }
    }

    // Login: credentials are sent in the POST body, never in the URL
    $login = $this->request('POST', '/auth/login', array(
        'username'   => $user,
        'password'   => $pass,
        'grant_type' => 'password',
        'scope'      => 'read_patron'
      ));

    // @todo: needs some feedback other than unknown user
    // (PAIA error responses contain "error" and "error_description")
    if (($login === null) ||
        ($login['status'] !== 200) ||
        !is_array($login['data']) ||
        empty($login['data']['access_token']))
    {
      return false;
    }

    $access_token = $login['data']['access_token'];

    // The login response contains the canonical patron identifier
    $patron = (!empty($login['data']['patron'])) ? $login['data']['patron'] : $user;

    $result = $this->getUserData($access_token, $patron, $user);

    // The token is not needed any more, so invalidate it (best effort)
    $this->request('POST', '/auth/logout', array('patron' => $patron), $access_token);

    return $result;
  }


  /**
   * Queries the patron data with a valid access token and builds the MRBS user name.
   *
   * PAIA access tokens in GBV hosting are by default valid for 3600 seconds;
   * only one query directly after login is needed.
   *
   * @param string $access_token  As received by the login request
   * @param string $patron        The patron identifier returned by PAIA
   * @param string $user          The login name entered by the user (library card number)
   *
   * @return string|false  The user name as formatted by $auth["paia"]["format"], or false
   */
  protected function getUserData($access_token, $patron, $user)
  {
    global $auth;

    $response = $this->request('GET', '/core/' . rawurlencode($patron), array(), $access_token);

    if (($response === null) ||
        ($response['status'] !== 200) ||
        !is_array($response['data']))
    {
      return false;
    }

    $patron_data = $response['data'];

    // Usertype (might be useful to restrict access by patron status)
    $user_type = null;
    if (!empty($patron_data['type'][0]))
    {
      $type_parts = explode(':', $patron_data['type'][0]);
      $user_type = isset($type_parts[2]) ? $type_parts[2] : null;
    }

    // Deny access for some user types
    // @todo: needs some feedback other than unknown user
    if (isset($auth["paia"]["restrict"]) && isset($user_type))
    {
      if (in_array($user_type, $auth["paia"]["restrict"]))
      {
        return false;
      }
    }

    // Membership end
    $expiry = null;
    if (!empty($patron_data['expires']))
    {
      $date = \DateTime::createFromFormat('Y-m-d', $patron_data['expires']);
      $expiry = ($date !== false) ? $date : null;
    }

    // Status ($patron_data['status'])
    // 0 = active,
    // 1 = inactive (OUS-Status 8 (Ausweisverlust), 9 "Siehe interne Bemerkung"),
    // 2 = inactive because account expired,
    // 3 = inactive because of outstanding fees,
    // 4 = inactive because account expired and outstanding fees

    $barcode = trim($user);

    // Format the user name as given in config (or fall back to the barcode)
    $display_name = $this->getNameFormat();
    $display_name = str_replace('#NAME', trim(isset($patron_data['name']) ? $patron_data['name'] : ''), $display_name);
    $display_name = str_replace('#BARCODE', $barcode, $display_name);

    // Keep patron data in the session. Try to save as little personal data
    // as possible; the name is already part of the user name if configured.
    if (isset($_SESSION))
    {
      $_SESSION["data"]['barcode']  = $barcode;
      $_SESSION["data"]['email']    = isset($patron_data['email']) ? $patron_data['email'] : '';
      $_SESSION["data"]['status']   = isset($patron_data['status']) ? $patron_data['status'] : null;
      $_SESSION["data"]['usertype'] = $user_type;
      $_SESSION["data"]['until']    = $expiry;
      $_SESSION["data"]['name']     = $display_name;
    }

    return $display_name;
  }


  /**
   * Gets a user object for the given MRBS user name (as returned by validateUser()).
   *
   * The parent implementation sets display name, level (via getDefaultLevel())
   * and a default e-mail address. For the currently logged in user the e-mail
   * address from PAIA is used instead, if there is one.
   *
   * @param string $username
   *
   * @return User|null
   */
  public function getUserFresh(string $username) : ?User
  {
    $user = parent::getUserFresh($username);

    if (!isset($user))
    {
      return null;
    }

    if (isset($_SESSION["data"]['barcode']) &&
        !empty($_SESSION["data"]['email']) &&
        (strcasecmp($this->extractBarcode($username), $_SESSION["data"]['barcode']) === 0))
    {
      $user->email = $_SESSION["data"]['email'];
    }

    return $user;
  }


  /**
   * Determines the access level of a user.
   *
   * Overrides the parent method, which compares the whole MRBS user name with
   * $auth["admin"]. Here the user name is "#NAME (#BARCODE)" (or similar), so
   * the library card number has to be extracted first.
   *
   * @param string|null $username  The MRBS user name
   *
   * @return int  0 = not logged in, 1 = normal user, $max_level = admin
   */
  protected function getDefaultLevel(?string $username) : int
  {
    global $auth, $max_level;

    // User not logged in
    if (!isset($username) || ($username === ''))
    {
      return 0;
    }

    $barcode = $this->extractBarcode($username);

    if (!empty($auth['admin']))
    {
      foreach ((array) $auth['admin'] as $admin)
      {
        if (strcasecmp($barcode, (string) $admin) === 0)
        {
          return isset($max_level) ? (int) $max_level : 2;
        }
      }
    }

    // Everybody else is access level 1
    return 1;
  }


  /**
   * Compatibility for MRBS versions that still call getUserLevel().
   *
   * @param string|null $user
   *
   * @return int
   */
  public function getUserLevel($user)
  {
    return $this->getDefaultLevel($user);
  }


  /**
   * Gets the configured name format.
   *
   * @return string
   */
  protected function getNameFormat() : string
  {
    global $auth;

    return (isset($auth["paia"]["format"]) && ($auth["paia"]["format"] !== ''))
           ? $auth["paia"]["format"]
           : '#BARCODE';
  }


  /**
   * Maps an MRBS user name back to the library card number by matching it
   * against the configured format. Falls back to the user name itself.
   *
   * @param string $username
   *
   * @return string
   */
  protected function extractBarcode(string $username) : string
  {
    $format = $this->getNameFormat();

    if (strpos($format, '#BARCODE') === false)
    {
      return $username;
    }

    $regex = '';
    $barcode_seen = false;
    foreach (preg_split('/(#NAME|#BARCODE)/', $format, -1, PREG_SPLIT_DELIM_CAPTURE) as $part)
    {
      if ($part === '#NAME')
      {
        $regex .= '.*?';
      }
      elseif ($part === '#BARCODE')
      {
        // Barcodes contain neither whitespace nor brackets
        $regex .= $barcode_seen ? '[^\s()]+' : '(?P<barcode>[^\s()]+)';
        $barcode_seen = true;
      }
      else
      {
        $regex .= preg_quote($part, '/');
      }
    }

    if (preg_match('/^' . $regex . '$/su', $username, $matches) && isset($matches['barcode']))
    {
      return $matches['barcode'];
    }

    return $username;
  }


  /**
   * Sends a request to the PAIA server.
   *
   * @param string      $method        'GET' or 'POST'
   * @param string      $path          Path below $auth["paia"]["host"], with leading slash
   * @param array       $params        Form parameters (POST only)
   * @param string|null $access_token  Sent as Bearer token if given
   *
   * @return array|null  array('status' => int, 'data' => decoded JSON or null),
   *                     or null if the server could not be reached
   */
  protected function request(string $method, string $path, array $params = array(), ?string $access_token = null) : ?array
  {
    global $auth;

    $url = rtrim($auth["paia"]["host"], '/') . $path;

    $headers = array('Accept: application/json');
    if (isset($access_token))
    {
      $headers[] = 'Authorization: Bearer ' . $access_token;
    }

    $http = array(
        'method'        => $method,
        'timeout'       => isset($auth["paia"]["timeout"]) ? (float) $auth["paia"]["timeout"] : 10.0,
        // Also return the body for 4xx/5xx so that we get the PAIA error
        'ignore_errors' => true
      );

    if ($method === 'POST')
    {
      $headers[] = 'Content-Type: application/x-www-form-urlencoded';
      $http['content'] = http_build_query($params, '', '&');
    }

    $http['header'] = implode("\r\n", $headers);

    // Suppress warning on wrong url/unreachable server
    $body = @file_get_contents($url, false, stream_context_create(array('http' => $http)));

    if ($body === false)
    {
      return null;
    }

    // Status of the last response (there may be several after redirects)
    // https://www.php.net/manual/en/reserved.variables.httpresponseheader.php
    $status = 0;
    if (isset($http_response_header) && is_array($http_response_header))
    {
      foreach ($http_response_header as $line)
      {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $matches))
        {
          $status = (int) $matches[1];
        }
      }
    }

    $data = json_decode($body, true);

    return array(
        'status' => $status,
        'data'   => (json_last_error() === JSON_ERROR_NONE) ? $data : null
      );
  }
}
// end TUBHH modification