<?php
namespace MRBS\Auth {

function fsockopen($host, $port, &$errno, &$error, $timeout)
{
  return ++$GLOBALS['test_pop_connection'];
}

function stream_set_timeout($stream, $timeout)
{
  return true;
}

function fgets($stream, $length)
{
  return array_shift($GLOBALS['test_pop_responses'][$stream]);
}

function fputs($stream, $data)
{
  $GLOBALS['test_pop_commands'][] = $data;
  return strlen($data);
}

function fclose($stream)
{
  return true;
}

function stream_get_meta_data($stream)
{
  return $GLOBALS['test_pop_encrypted'] ? ['crypto' => ['protocol' => 'TLS']] : [];
}

function ldap_connect($uri)
{
  return 'ldap connection';
}

function ldap_start_tls($ldap)
{
  return $GLOBALS['test_ldap_tls_succeeds'];
}

function ldap_error($ldap)
{
  return 'StartTLS unavailable';
}

function ldap_get_option($ldap, $option, &$value)
{
  return false;
}

function ldap_unbind($ldap)
{
  $GLOBALS['test_ldap_unbound'] = true;
  return true;
}

function ldap_bind($ldap, $dn = null, $password = null)
{
  $GLOBALS['test_ldap_binds'][] = [$dn, $password];
  return true;
}

function ldap_escape($value, $ignore = '', $flags = 0)
{
  return $value;
}

function ldap_search($ldap, $base_dn, $filter)
{
  return 'search result';
}

function ldap_count_entries($ldap, $result)
{
  return 1;
}

function ldap_get_entries($ldap, $result)
{
  return [['dn' => 'uid=testuser,dc=example']];
}
}

namespace MRBS\SessionHandler {
// Record the cookies that are set.  PHP 7.3 and later pass an array of options.
function setcookie($name, $value = '', $options = 0)
{
  $GLOBALS['test_cookies'][$name] = ['value' => $value, 'expires' => is_array($options) ? $options['expires'] : $options];
  return true;
}
}

namespace MRBS {
// url_base() normally lives in init.inc, which performs runtime side effects (sessions, database
// access) that we do not want in this harness.  Provide a fixed base so that url_validate_local()
// can be exercised in isolation.
function url_base() : string
{
  return 'http://localhost/';
}
}

namespace {

use MRBS\Auth\AuthConfig;
use MRBS\Auth\AuthLdap;
use MRBS\Auth\AuthPop3;
use MRBS\Mailer;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

define('MRBS_ROOT', getcwd());
define('MRBS_MIN_PHP_VERSION', '7.2.5');
if (!defined('LDAP_ESCAPE_FILTER'))
{
  define('LDAP_ESCAPE_FILTER', 1);
  define('LDAP_ESCAPE_DN', 2);
}
require MRBS_ROOT . '/lib/autoload.inc';
require MRBS_ROOT . '/functions_global.inc';
require MRBS_ROOT . '/systemdefaults.inc.php';
require MRBS_ROOT . '/functions.inc';

function check($condition, $message)
{
  if (!$condition)
  {
    throw new \RuntimeException($message);
  }
}

// url_validate_local() must reject open-redirect payloads that browsers resolve to an external
// host even though parse_url() reports them as a mere path (open redirect via target_url/returl).
foreach (['/\evil.com', '\\\\evil.com', '/\/evil.com', '//evil.com', 'https:/evil.com', 'http:/\evil.com'] as $url)
{
  check(\MRBS\url_validate_local($url) === null, "url_validate_local() must reject '$url'");
}
// ...but genuinely local URLs must still be accepted.
foreach (['index.php', 'index.php?view=day&area=2', 'http://localhost/index.php', '/edit_entry.php?id=3'] as $url)
{
  check(\MRBS\url_validate_local($url) === $url, "url_validate_local() must accept '$url'");
}

// url_validate_remote() must reject SSRF/local-file vectors in the iCalendar import-by-URL feature:
// non-http(s) schemes and stream wrappers, and hosts that resolve to a non-public address (given
// directly or via a name such as 'localhost').
foreach ([
  'file:///etc/passwd',
  'php://filter/convert.base64-encode/resource=/etc/passwd',
  'compress.zlib://http://example.com/x',
  'ftp://example.com/x',
  'data://text/plain;base64,QQ==',
  'phar://x/y',
  'http://127.0.0.1/x',
  'http://127.1/x',
  'http://2130706433/x',
  'http://[::1]/x',
  'http://10.0.0.1/x',
  'http://169.254.169.254/latest/meta-data/',
  'http://100.64.0.1/x',
  'http://[::ffff:127.0.0.1]/x',
  'http://[64:ff9b::7f00:1]/x',
  'http://[2002:7f00:1::]/x',
  'http://localhost/x',
] as $url)
{
  check(\MRBS\url_validate_remote($url) === null, "url_validate_remote() must reject '$url'");
}
// ...but a public http(s) URL must still be accepted.
foreach (['http://93.184.216.34/x', 'https://93.184.216.34/calendar.ics'] as $url)
{
  check(\MRBS\url_validate_remote($url) === $url, "url_validate_remote() must accept '$url'");
}
check(\MRBS\ip_is_public('2606:4700:4700::1111'), 'A public IPv6 address must be accepted');

// The fetch must connect to the address that was checked, not look the host up again (DNS
// rebinding), and must not follow redirects.  Test this against a throwaway local server.
$router = tempnam(sys_get_temp_dir(), 'router');
file_put_contents($router, '<?php
if ($_SERVER["REQUEST_URI"] === "/redirect") { header("Location: /ok"); exit; }
echo $_SERVER["HTTP_HOST"];
');
$socket = stream_socket_server('tcp://127.0.0.1:0');
$address = stream_socket_get_name($socket, false);
$port = substr(strrchr($address, ':'), 1);
fclose($socket);
$server_process = proc_open('exec ' . escapeshellarg(PHP_BINARY) . " -S $address " . escapeshellarg($router),
                            [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);
for ($i = 0; ($i < 100) && !($connection = @stream_socket_client("tcp://$address")); $i++)
{
  usleep(50000);
}
try
{
  // '.invalid' never resolves, so this only works if the given address is used
  $handle = \MRBS\open_url_at_ip("http://pinned.invalid:$port/ok", '127.0.0.1');
  check($handle !== false, 'The fetch must connect to the given address');
  check(stream_get_contents($handle) === "pinned.invalid:$port", 'The fetch must send the original host');
  check(\MRBS\open_url_at_ip("http://pinned.invalid:$port/redirect", '127.0.0.1') === false,
        'Redirects must not be followed');
  check(\MRBS\open_remote_url("http://127.0.0.1:$port/ok") === false,
        'open_remote_url() must not fetch from a non-public address');
}
finally
{
  proc_terminate($server_process);
  unlink($router);
}

// The multisite site name is used in a file path, so must be a single directory name
foreach (['..', '.', '', '../x', 'a/b', '..\\x', "a\0b", ['a']] as $site)
{
  check(!is_valid_site_name($site), 'Unsafe site name must be rejected: ' . var_export($site, true));
}
foreach (['a', 'site-1', 'example.com', 'Room Bookings'] as $site)
{
  check(is_valid_site_name($site), "Site name '$site' must be accepted");
}

// Passwords and keys must not be written to the error log
$redact = new \ReflectionMethod(\MRBS\Errors\Errors::class, 'redactCredentials');
$redact->setAccessible(true);
$secrets = ['username' => 'u', 'password' => 'p', 'password0' => 'p0', 'password1' => 'p1', 'kiosk_password' => 'k', 'key' => 'r'];
$redacted = $redact->invoke(null, $secrets + ['id' => '1']);
foreach (array_keys($secrets) as $name)
{
  check($redacted[$name] === '****', "'$name' must be redacted from logs");
}
check($redacted['id'] === '1', 'Other variables must still be logged');

// Each cookie session must keep its own expiry time, whatever other sessions are doing
function write_cookie_session(\MRBS\SessionHandler\SessionHandlerCookie $handler, string $id, int $lifetime, bool $read) : int
{
  session_set_cookie_params($lifetime);
  session_start();
  $_SESSION = [];
  if ($read)
  {
    $_COOKIE[$id] = $GLOBALS['test_cookies'][$id]['value'];
    check($handler->read($id) !== '', 'The session cookie must be readable');
    $_SESSION = [];
  }
  $handler->write($id, 'test|i:1;');
  session_abort();
  return $GLOBALS['test_cookies'][$id]['expires'];
}
$handler = new \MRBS\SessionHandler\SessionHandlerCookie('test secret');
$now = time();
$first = write_cookie_session($handler, 'first', 100, false);
$second = write_cookie_session($handler, 'second', 1000, false);
check(($first >= $now + 100) && ($first <= time() + 100), 'A new session must expire after its lifetime');
check(($second >= $now + 1000) && ($second <= time() + 1000), 'Each new session must have its own expiry time');
$handler = new \MRBS\SessionHandler\SessionHandlerCookie('test secret');
check(write_cookie_session($handler, 'first', 1000, true) === $first, 'An existing session must keep its expiry time');
check(write_cookie_session($handler, 'browser', 0, false) === 0, 'A lifetime of 0 must last until the browser closes');

class SmtpWithoutTls extends SMTP
{
  public $authenticated = false;

  public function connect($host, $port = null, $timeout = 30, $options = [])
  {
    return true;
  }

  public function hello($host = '')
  {
    return true;
  }

  public function getServerExt($name)
  {
    return false;
  }

  public function startTLS()
  {
    return false;
  }

  public function authenticate($username, $password, $authtype = null, $oauth = null)
  {
    $this->authenticated = true;
    return true;
  }

  public function connected()
  {
    return false;
  }

  public function close()
  {
  }
}

function pop_login($greeting, $apop_response, $encrypted, $allow_insecure)
{
  global $pop3_host, $pop3_port, $pop3_allow_insecure_auth;
  $pop3_host = 'test';
  $pop3_port = 110;
  $pop3_allow_insecure_auth = $allow_insecure;
  $GLOBALS['test_pop_connection'] = 0;
  $GLOBALS['test_pop_encrypted'] = $encrypted;
  $GLOBALS['test_pop_commands'] = [];
  $GLOBALS['test_pop_responses'] = [
    1 => [$greeting, $apop_response],
    2 => ["+OK ready\r\n", "+OK user\r\n", "+OK authenticated\r\n"]
  ];

  return (new AuthPop3())->validateUser('testuser', 'testpassword');
}

$warnings = [];
set_error_handler(function ($severity, $message) use (&$warnings) {
  $warnings[] = $message;
  return true;
});

check(empty($auth['user']), 'Config authentication must not have default users');
$config_auth = new AuthConfig();
check($config_auth->validateUser('administrator', 'secret') === false, 'Example admin must not authenticate');
$auth['user']['configured'] = 'configured-password';
check($config_auth->validateUser('configured', 'configured-password') === 'configured', 'Configured user must authenticate');

check(pop_login("+OK <challenge>\r\n", "+OK authenticated\r\n", false, false) === 'testuser', 'APOP must still work');
check(pop_login("+OK <challenge>\r\n", "-ERR\r\n", false, false) === false, 'Plaintext fallback must be rejected');
check(!in_array("PASS testpassword\r\n", $GLOBALS['test_pop_commands'], true), 'Rejected fallback must not send a password');
check(pop_login("+OK ready\r\n", null, false, false) === false, 'Missing APOP challenge must not enable plaintext fallback');
check(!in_array("PASS testpassword\r\n", $GLOBALS['test_pop_commands'], true), 'Missing challenge must not cause a password to be sent');
check(pop_login("+OK ready\r\n", null, true, false) === 'testuser', 'Encrypted USER/PASS must work');
check(pop_login("+OK ready\r\n", null, false, true) === 'testuser', 'Explicit plaintext opt-in must work');
check(count($warnings) === 2, 'Rejected POP3 connections must produce warnings');

$mail_settings['admin_backend'] = 'smtp';
$smtp_settings['auth'] = true;
$mailer = new Mailer($mail_settings, $sendmail_settings, $smtp_settings);
check($mailer->SMTPSecure === PHPMailer::ENCRYPTION_STARTTLS, 'Authenticated SMTP must require STARTTLS by default');
$smtp = new SmtpWithoutTls();
$mailer->setSMTPInstance($smtp);
check($mailer->smtpConnect() === false, 'SMTP must fail if STARTTLS is unavailable');
check(!$smtp->authenticated, 'SMTP must not authenticate after STARTTLS fails');
$smtp_settings['secure'] = 'ssl';
$mailer = new Mailer($mail_settings, $sendmail_settings, $smtp_settings);
check($mailer->SMTPSecure === PHPMailer::ENCRYPTION_SMTPS, 'Explicit SMTP SSL must be preserved');
$smtp_settings['secure'] = '';
$smtp_settings['allow_insecure_auth'] = true;
$mailer = new Mailer($mail_settings, $sendmail_settings, $smtp_settings);
check($mailer->SMTPSecure === '', 'Explicit insecure SMTP opt-in must be preserved');
$smtp = new SmtpWithoutTls();
$mailer->setSMTPInstance($smtp);
check($mailer->smtpConnect() === true && $smtp->authenticated, 'Explicit SMTP plaintext opt-in must permit authentication');
$smtp_settings['allow_insecure_auth'] = false;
$smtp_settings['auth'] = false;
$mailer = new Mailer($mail_settings, $sendmail_settings, $smtp_settings);
check($mailer->SMTPSecure === '', 'Unauthenticated SMTP behavior must be preserved');
$smtp_settings['auth'] = true;
$smtp_settings['secure'] = 'invalid';
try
{
  new Mailer($mail_settings, $sendmail_settings, $smtp_settings);
  throw new \RuntimeException('Invalid SMTP security setting was accepted');
}
catch (\PHPMailer\PHPMailer\Exception $e)
{
  check(strpos($e->getMessage(), 'Invalid SMTP security setting') !== false, 'Wrong SMTP error');
}

$ldap_class = new \ReflectionClass(AuthLdap::class);
$options = $ldap_class->getProperty('all_ldap_opts');
$options->setAccessible(true);
$config_items = $ldap_class->getProperty('config_items');
$config_items->setAccessible(true);
$config_items->setValue(null, ['ldap_filter', 'ldap_dn_search_dn', 'ldap_dn_search_password']);
$ldap_options = [
  'ldap_host' => ['test'],
  'ldap_tls' => [true],
  'ldap_allow_insecure_auth' => [true],
  'ldap_user_attrib' => ['uid'],
  'ldap_base_dn' => ['dc=example']
];
$options->setValue(null, $ldap_options);
$set_options = $ldap_class->getMethod('setOptions');
$set_options->setAccessible(true);
$GLOBALS['test_ldap_tls_succeeds'] = true;
check($set_options->invoke(null, 'ldap connection', 0) === true, 'Successful LDAP StartTLS must proceed');
$GLOBALS['test_ldap_tls_succeeds'] = false;
$GLOBALS['test_ldap_unbound'] = false;
$GLOBALS['test_ldap_binds'] = [];
$ldap = $ldap_class->newInstanceWithoutConstructor();
$object = [];
check($ldap->action('unused', 'testuser', $object) === false, 'Failed LDAP StartTLS must fail authentication');
check($GLOBALS['test_ldap_unbound'], 'Failed LDAP connection must be closed');
check(empty($GLOBALS['test_ldap_binds']), 'Failed LDAP StartTLS must not bind even with plaintext opt-in');
check(end($warnings) === 'LDAP StartTLS failed: StartTLS unavailable', 'Failed LDAP StartTLS must be reported');

$ldap_options['ldap_tls'] = [false];
$ldap_options['ldap_allow_insecure_auth'] = [false];
$options->setValue(null, $ldap_options);
$object = ['pass' => 'testpassword'];
check($ldap->action('validateUserCallback', 'testuser', $object) === false, 'Plaintext LDAP login must be rejected');
check(empty($GLOBALS['test_ldap_binds']), 'Rejected LDAP login must not send a password');
check(end($warnings) === 'LDAP password authentication requires an encrypted connection', 'Rejected LDAP login must be reported');

$ldap_options['ldap_dn_search_attrib'] = ['uid'];
$ldap_options['ldap_dn_search_dn'] = ['cn=search'];
$ldap_options['ldap_dn_search_password'] = ['search-password'];
$options->setValue(null, $ldap_options);
$object = [];
check($ldap->action('getUserCallback', 'testuser', $object) === false, 'Plaintext LDAP search bind must be rejected');
check(empty($GLOBALS['test_ldap_binds']), 'Rejected LDAP search must not send a password');

$ldap_options['ldap_allow_insecure_auth'] = [true];
$options->setValue(null, $ldap_options);
$object = ['pass' => 'testpassword'];
check($ldap->action('validateUserCallback', 'testuser', $object), 'Opted-in LDAP search and login must work');
check($GLOBALS['test_ldap_binds'][0] === ['cn=search', 'search-password'], 'Search account must bind before login');
check($GLOBALS['test_ldap_binds'][1] === ['uid=testuser,dc=example', 'testpassword'], 'User must bind after LDAP search');
unset($ldap_options['ldap_dn_search_attrib'], $ldap_options['ldap_dn_search_dn'], $ldap_options['ldap_dn_search_password']);

$ldap_bind = $ldap_class->getMethod('ldapBind');
$ldap_bind->setAccessible(true);
check($ldap_bind->invoke(null, 'ldap connection'), 'Anonymous LDAP bind must remain available');

$options->setValue(null, $ldap_options);
$object = ['pass' => 'testpassword'];
check($ldap->action('validateUserCallback', 'testuser', $object), 'Explicit LDAP plaintext opt-in must work');
$ldap_options['ldap_allow_insecure_auth'] = [false];
$ldap_options['ldap_host'] = ['ldaps://test'];
$options->setValue(null, $ldap_options);
$object = ['pass' => 'testpassword'];
check($ldap->action('validateUserCallback', 'testuser', $object), 'LDAPS login must work');
$ldap_options['ldap_host'] = ['ldap://test'];
$ldap_options['ldap_tls'] = [true];
$options->setValue(null, $ldap_options);
$GLOBALS['test_ldap_tls_succeeds'] = true;
$object = ['pass' => 'testpassword'];
check($ldap->action('validateUserCallback', 'testuser', $object), 'Successful StartTLS login must work');
restore_error_handler();

echo "Security checks passed\n";
}
