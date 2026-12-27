<?php
// Checks which accounts a password reset request creates a key for, and where the key is sent.
// Needs a database, so must be run inside the MRBS container:
//   docker exec -i CONTAINER php < test/ci/password-reset-checks.php
namespace MRBS;

chdir('/var/www/html');
require 'defaultincludes.inc';

// MRBS's own exception handler exits successfully, so replace it to make sure that failures are seen
set_exception_handler(function (\Throwable $e) {
  fwrite(STDERR, 'Password reset checks failed: ' . $e->getMessage() . "\n");
  exit(1);
});

function check($condition, $message)
{
  if (!$condition)
  {
    throw new \RuntimeException($message);
  }
}

// The queued emails, which are read and discarded directly so that none is ever sent
function mail_queue() : \ReflectionProperty
{
  $property = new \ReflectionProperty(MailQueue::class, 'mails');
  $property->setAccessible(true);
  return $property;
}

function clear_mail_queue() : void
{
  mail_queue()->setValue(null, []);
}

// Returns the emails that a reset request queues, as an array of usernames indexed by recipient
function request_reset(string $login) : array
{
  clear_mail_queue();
  auth()->requestPassword($login);

  $result = [];
  foreach (mail_queue()->getValue() as $mail)
  {
    check(preg_match('/href="([^"]+)"/', $mail['html_body'], $matches) === 1, 'No reset link');
    parse_str(parse_url($matches[1], PHP_URL_QUERY), $query);
    $usernames = $query['usernames'];
    sort($usernames);
    foreach ($usernames as $username)
    {
      check(auth()->isValidReset($username, $query['key']), "The key must be valid for '$username'");
    }
    // A key must not be valid for any other account
    foreach (db()->query_array("SELECT name FROM " . _tbl('users')) as $name)
    {
      check(in_array($name, $usernames) || !auth()->isValidReset($name, $query['key']),
            "The key must not be valid for '$name'");
    }
    $result[$mail['addresses']['to']] = $usernames;
  }

  clear_mail_queue();
  ksort($result);
  return $result;
}

function check_reset(string $login, array $expected) : void
{
  ksort($expected);
  $actual = request_reset($login);
  check($actual === $expected, "Reset for '$login' sent " . json_encode($actual) . ', expected ' . json_encode($expected));
}

global $auth, $mail_settings;
$mail_settings['disabled'] = false;

// The attackers are added first, so that they are returned first
$users = [
  'prc_attacker' => 'janesmith@mail.example.test',
  'prc_victim'   => 'jane.smith@mail.example.test',
  'prc_local'    => 'jane.smith@attacker.example.test',
  'prc_accent'   => 'jane.smith@mail.éxample.test',
  'prc_gmail1'   => 'john.doe@gmail.com',
  'prc_gmail2'   => 'JohnDoe@googlemail.com',
];

function delete_users(array $users) : void
{
  foreach (array_keys($users) as $name)
  {
    db()->command("DELETE FROM " . _tbl('users') . " WHERE name=?", [$name]);
  }
}

delete_users($users);
try
{
  foreach ($users as $name => $email)
  {
    db()->command("INSERT INTO " . _tbl('users') . " (level, name, email) VALUES (1, ?, ?)", [$name, $email]);
  }

  // GHSA-gpj3-h633-6q7w: a Gmail address must not match other domains
  check_reset('"jane.smith@mail.example.test"@gmail.com', []);

  // Gmail addresses that are equivalent belong to one mailbox
  $sent = request_reset('j.o.h.n.doe@gmail.com');
  check(array_values($sent) === [['prc_gmail1', 'prc_gmail2']], 'Gmail aliases must share one email');

  // Addresses that the database collation treats as equal must not share a key
  $sent = request_reset('jane.smith@mail.example.test');
  check(($sent['jane.smith@mail.example.test'] ?? null) === ['prc_victim'], 'The victim must get their own key');

  // A local part can match several mailboxes, each of which must only get a key for its own accounts
  $auth['allow_local_part_email'] = true;
  check_reset('jane.smith', [
    'jane.smith@mail.example.test'     => ['prc_victim'],
    'jane.smith@attacker.example.test' => ['prc_local'],
    'jane.smith@mail.éxample.test'     => ['prc_accent'],
  ]);

  // A username request only goes to that user
  check_reset('prc_victim', ['jane.smith@mail.example.test' => ['prc_victim']]);
}
finally
{
  delete_users($users);
  clear_mail_queue();
}

echo "Password reset checks passed\n";
