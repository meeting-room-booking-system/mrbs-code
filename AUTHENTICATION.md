# MRBS Users Authentication

## Principles

### User interface

MRBS pages can be accessed and used, depending on the user's access level.

There are three levels of access in MRBS:

- Level 0 - Unknown user
- Level 1 - Authenticated user
- Level 2 - Administrator

Level 0 users can view most pages, but cannot make any change.

Level 1 users can make bookings, and can change their own bookings.
Level 2 users - The administrators - are allowed to modify other people's
bookings. Administrators also have the ability to add and remove rooms and
areas.

Before accessing a restricted page, MRBS prompts the user for a name and
password. Then it connects to an authentication server, which is responsible
for deciding if the user/password pair is valid. If it is, MRBS then checks if
the name is in its list of administrators. Finally MRBS grants access to the
page at the right level. The name and password are recorded for the duration of
the session, and won't be asked for again.

### Configuration

MRBS authentication configuration is done in file config.inc.php.

This file contains a section for authentication parameters, where several
choices must be made:

- The session management scheme. (How to prompt for a user/password,
  and how keep track of it)
- The authentication method. (What kind of server will verify the
  user/password validity)
- The list of administrators (not used by the 'db' authentication method)

There are several alternative authentication methods. They differ by the type
of authentication server they can connect to, and by the kind of program used
for communicating with that server. Each method is implemented in a pluggable
module. There are two general categories:

- Internal PHP modules, which connect directly to an authentication
  server. These modules may require additional parameter settings in
  config.inc.php.
- External programs, that do the same after being invoked by the
  special "ext" PHP authentication module.

Internal PHP modules support the following kinds of authentication servers:
LDAP servers; POP3 email servers; IMAP email servers; NW servers.
In addition, three special internal modules support a local list of users for
one; a local list of users stored in the database for the second; and
authenticating anybody for the other.

External programs support: NT Domain controllers; Netware servers; PAM servers.

## Which authentication scheme to choose

The default authentication scheme is 'db', which stores users' details in the
MRBS database in the 'users' table.  However, the right choice for you will
depend on whether your users are already listed somehere else.

If they're all in a closed organization (eg a private company or a university),
then this organization probably already has its own authentication service.
MRBS can connect to several kinds of services, such as LDAP servers, NT domain
controllers, Netware servers and POP3 or IMAP mail servers.

If your website is using a Joomla! or WordPress CMS and you already require your
users to authenticate, then MRBS can be configured to authenticate your users
against the existing list of users in the CMS.

### PHP authentication modules
| Type | Description | Pros | Cons |
| --- | --- | --- | --- |
| `none` | Every user is accepted. This was for example the case of the MRBS 1.1 IP address and computer name "authentications". | - Very simple to setup. | - No security at all. |
| `config` | Users are listed in config.inc.php. | - Simple to setup.<br>- Not dependent on an external authentication server, so usable on the Internet. | - Users cannot update their own password.<br>- Administrators manually set the user passwords, which is against normal confidentiality rules. |
| `db (default)` | Users validated using web-based authentication based on a table in mrbs database | - Simple to setup<br>- Built in MRBS but more secure than 'config'<br>- Easy to configure | - Does not use existing directory |
| `db_ext` | Users validated using a table in an external database | - Uses an existing authentication database thereby saving directory duplication.<br>- easy to configure |  |
| `ldap` | Users validated using LDAP directory services. | - For corporate intranets using LDAP directory services. | - Does not work on the Internet? |
| `pop3` | Users validated by a POP3 mail server. | - For groups of users all having an Email address on the same server. | - Technically works on the Internet, but it's unlikely all users of a site will have an Email address on the same mail server. |
| `imap` | Users validated by an IMAP mail server. | - For groups of users all having an Email address on the same server. | - Technically works on the Internet, but it's unlikely all users of a site will have an Email address on the same mail server. |
| `imap_php` | A more up to date version of imap |  |  |
| `nw` | Users validated by Netware server (user contrib.) | - ? | - This is only going to work on Linux. |
| `ext` | Validation is delegated to an external program. | - Lots of possibilities. | - Most available programs work only under Unix. |
| `joomla` | Users are validated against a Joomla! installation running on the same server |  |  |
| `wix` | Users are validated against members registered on a Wix website. | - Users don't need to have two sets of login details<br>- Administrators only have to manage users in one place (Wix) | - Not a single signon/ signoff solution<br>- Can be slight delays in retrieving user details from a remote Wix site |
| `wordpress` | Users are validated against a WordPress installation running on the same server |  |  |
| `cas` | Users are validated against a CAS server | - Federated login<br>- Single signon<br>- Single signoff | - Requires a CAS server |
| `saml` | Users are validated against a SimpleSamlPhp installation running on the same server | - Federated login<br>- Single signon<br>- Single signoff<br>- Hooks into SAML infra | - Must set up SimpleSamlPhp<br>- SAML knowledge recommended |
| `idcheck` | For use with mod_idcheck idcheck.sourceforge.net Must be used together with the 'remote_user' session scheme. |  |  |

### External authentication programs
| Program | Description | Pros | Cons |
| --- | --- | --- | --- |
| `crypt_passwd.pl` | Perl script which reads a 'shadow' style file with usernames and crypted passwords. | - Easy to setup | - Relies upon a special users file. |
| `auth_pam.pl` | Uses PAM | - For Unix system uses PAM (especially Linux, but also SUN Solaris) |  |

## Which session scheme to choose

The session scheme is the way the user and password is queried and recorded.

The default session scheme is 'php'.  Some authentication schemes, eg 'joomla',
'wordpress', 'cas' and 'saml' require you to use their own session schemes. The
others are left in for historical reasons:

| Type | Description | Pros | Cons |
| --- | --- | --- | --- |
| `php (default)` | Use PHP's native session handling. Recommended. Session data is saved in the MRBS database. | - Recommended by PHP doctors, PHP moms, etc. | - Any? |
| `http` | Use the "HTTP basic authentication" protocol to get a user/password popup. | - Simple.<br>- This was the default in MRBS 1.1 for most authentication schemes. | - Incompatible with IIS web servers.<br>- No way to log out. |
| `cookie` | Save the user/password in cookies on the client's web browser. | - Less demanding for the server than PHP native sessions. (No files stored) | - Some users disable cookies on their browser. |
| `nt` | The users identity is queried AND validated by an NT/IIS server running in authenticated access mode. (That is anonymous access disabled, or Access Control Lists enabled) Use in combination with authentication "none", as the authentication is already done by IIS during the session initiation. | - For corporate intranets using NT/2000/XP servers in authenticated access mode. | - Incompatible with Linux servers by definition.<br>- Does not work on the Internet.<br>- Does not allow anonymous browsing. |
| `omni` | The users identity is queried AND validated by an Omnicron OmniHTTPd web server. Use in combination with authentication "none", as authentication is already done by OmniHTTPd during the session initiation. | - For users of Omnicron OmniHTTPd web servers. | - For users of Omnicron OmniHTTPd web servers. |
| `remote_user` | The user's identity is determined by reading the REMOTE_USER environment variable. Use in combination with authentication "none", as authentication has already been done by the system that sets REMOTE_USER | - For users that already have an wider auth. scheme that sets REMOTE_USER, allows MRBS to use that scheme | - Requires a web server setup that sets REMOTE_USER. Could be hard to set up |
| `ip` | Users are identified by the IP address of their computer. Use in combination with authentication "none" or "config". | - Easy to setup, for MRBS evaluation. | - Incompatible with DHCP.<br>- Users cannot make changes from a different computer. |
| `host` | Users are identified by the DNS name of their host computer. Use in combination of authentication "none" or "config". | - Easy to setup, for MRBS evaluation. | - Users cannot make changes from a different computer. |
| `joomla` | Use when using Joomla! authentication. |  |  |
| `wordpress` | Use when using WordPress authentication. |  |  |
| `cas` | Use when using CAS authentication. | - Federated login<br>- Single signon<br>- Single signoff | - Requires a CAS server |
| `saml` | Use when using SAML authentication. | - Federated login<br>- Single signon<br>- Single signoff<br>- Hooks into SAML infra | - Must set up SimpleSamlPhp<br>- SAML knowledge recommended |

## How to configure authentication

### Users

You don't configure users in MRBS. Users (and their password) are configured in
an external authentication server.

Exceptions:

- The "config" authentication is managed by MRBS, using a list of names and
passwords in config.inc.php. This is done by specifying: $auth["user"][
"username1"] = "password1"; $auth["user"]["username2"] = "password2";
etc
- The "db" authentication is managed by MRBS, using a list of names and
passwords stored in the MRBS database.

### Administrators

Prerequisite: Administrators are also users. They must have a valid user name
and password in the selected authentication server.

Administrators are defined in config.inc.php. This is done by specifying:
```php
$auth["admin"][] = "username1";

$auth["admin"][] = "username2";
```
etc

You can have as many administrators as you want in this list.

Exceptions:

- In the "db" authentication method, access rights are stored in the MRBS
database and are managed by MRBS.

The default MRBS configuration uses PHP sessions, and a user list in
config.inc.php for authentication. It defines three demo users 'alice' 'bob'
and 'administrator'. The 'administrator' user is also in the administrators
list by default. You will almost surely want to change these.

If IP authentication is used, for "username" use the IP address.

In this case, make sure to define the local host (127.0.0.1) as an
administrator. This allows to conveniently administer the reservation system
locally on the server.

### Session type

Choose one type in the list above, and set the $auth["session"] parameter in
config.inc.php. Example:

```php
$auth["session"] = "php";
```

### Authentication type

Choose the internal authentication module you want.

### Internal PHP modules

If it's an internal PHP module, set the $auth["type"] parameter in
confing.inc.php. Example:

```php
$auth["type"] = "pop3";
```

Then set the type-specific parameters in config.inc.php. See details in the
authentication descriptions below.

### External programs

If you want to use an external authentication program, set $auth["type"] =
"ext"; and set the additional parameters:

The arguments in $auth["params"] can be supplied as a whitespace-separated
string or as an array of strings. A string is split on whitespace; it is not
parsed as a shell command. Use an array when an argument itself contains
spaces. On PHP versions before 7.4, MRBS uses exec() on non-Windows systems;
on Windows, it requires PHP 8.1.29+, 8.2.20+, 8.3.8+ or 8.4+ to avoid unsafe
process invocation (CVE-2024-5585).

- The name of the selected program in $auth["prog"].
  Don't forget to prefix it with "./" under Unix and ensure that the
  program is executable by the "user" that the webserver runs as.
  Example:

  ```php
  $auth["prog"] = "./crypt_passwd.pl";
  ```

- The arguments to pass to the above program in $auth["params"].


  ```php
  $auth["params"] = "passwd_file #USERNAME# #PASSWORD#";
  // Or, to pass an argument containing spaces:
  $auth["params"] = ["passwd_file", "#USERNAME#", "#PASSWORD#"];
  ```

  At runtime "#USERNAME#" and "#PASSWORD#" will get replaced with the username
  and password that the user entered to login. Array elements are passed as
  individual arguments.


## Internal PHP Authentication Modules Configuration

### Config Authentication

Config Authentication uses no external server. It uses a list of users
config.inc.php. Configure it as follows:

```php
$auth["type"] = "config";
```

Then add the list of users:

```php
$auth["user"]["username1"] = "password1";

$auth["user"]["username2"] = "password2";
```
etc

No example users are enabled by default.

Note: If the password contains the characters \ or $, then it's necessary to
prefix them with a \. For example for password pa$$word, use the string =
"pa\$\$word".

Finally put at least one of the users in the administrator's list.

```php
$auth["admin"][] = "username2";
```

etc


### DB Authentication

Authentication method, usable on the Internet.

It works by storing the list of users in a new table called mrbs_users in
the mrbs database.  The authentication is done by the class \MRBS\Auth\AuthDb.
Enable it by setting $auth["type"]="db" in config.inc.php.

The list of users is displayed by clicking on the "Users" menu item in the
top banner.  This list is managed by module edit_users.php. Administrators
have the right to edit every entry, and add or remove users. Ordinary users
only have the right to edit their own entry.

When you first run MRBS it will prompt you to set up a user with administrator
rights. Until you do this the system is open and the first person to use MRBS
will be able to set up an administrator and lock you out of the system.  You
will then only be able to get back into the system by emptying the users
table.

Once you have set up the first administrator you can then log on to the system
using the username and password you have just created and create more users.

Upgrading from pre-1.4.2 systems:

Versions of MRBS before 1.4.2 did not store access rights in the database
and relied on the list of admins in the config file.    If you are upgrading
from a pre-1.4.2 system, MRBS will automatically upgrade the users table in the
database by adding a field for access rights level and give admin rights to
those users for whom admin access is defined in the config file.   So, if
upgrading, you will need to make sure that your admins are set in the config
file until you have run edit_users.php (by following the "User list" link) for
the first time.  Once you have run edit_users.php the admin definitions in the
config file are no longer used and can be deleted if you wish.

It's possible, and very simple, to add new application-specific fields in
the mrbs_users table. No change is needed to the MRBS code. It will automatically
detect the new fields and add columns for them.  You can turn the field names
into meaningful labels by using the $vocab_override config setting, eg

```php
$vocab_override['en']['address'] = 'Postal address';
```

Future improvements
 - Have a second level of administrators (level 3 users), with only such
 level 3 users allowed to edit the user database. This would be similar to
 all other authentications in mrbs, which delegate the user accounts
 management to an external authority.


### External DB (db_ext) Authentication

Authentication method, usable on the Internet.

It works by using one of the installer's own databases. The database can
be any database system for which MRBS has a database abstraction. You can
configure how to connect to the database server, what kind of database
system it is (mysql, mysqli, pgsql currently), the database/table to
use and the names of the "user" and "password" columns.

The configuration items are held in config.inc.php and are as follows:

```php
$auth['db_ext']['db_system'] = 'mysql'; /* Or 'mysqli', 'pgsql' */
$auth['db_ext']['db_host'] = 'localhost';
```

The server to connect to.

```php
$auth['db_ext']['db_username'] = 'authuser';
$auth['db_ext']['db_password'] = 'authpass';
```

The MySQL username and password to connect with.

```php
$auth['db_ext']['db_name'] = 'authdb';
```

The name of the database.

```php
$auth['db_ext']['db_table'] = 'users';
```

The table that holds the authentication data.

```php
$auth['db_ext']['column_name_username'] = 'name';
$auth['db_ext']['column_name_password'] = 'password';
```

The names of the two columns that hold the authentication data.

```php
$auth['db_ext']['password_format'] = 'md5';
```

This is the format of the password entries in the table. You can specify
'md5', 'sha1', 'sha256', 'crypt' or 'plaintext'.

```php
$auth['db_ext']['column_name_level'] = 'level';
```

This configuration item is optional and contains the name of the column
that hold the access level of the user.


### POP3 Authentication

MRBS has POP3 Authentication support.  This method first tries APOP and can
fall back to standard USER/PASS.  USER/PASS requires an encrypted connection by
default; configure an SSL/TLS stream wrapper in `$pop3_host`, for example
`ssl://pop3.example.com` with port `995`.  If a trusted deployment requires
plaintext USER/PASS, set `$pop3_allow_insecure_auth = true` in `config.inc.php`.
This exposes passwords to anyone able to observe the connection.

POP3 authentication can be enabled by setting config.inc.php as follows:

```php
$auth["type"] = "pop3";
```

Also you will need to change the section:

```php
# 'auth_pop3' configuration settings

# Where is the POP3 server
$pop3_host = "pop3-server-name";
# The POP3 server port
$pop3_port = "110";
```

Use the port required by your server.  Port 110 normally uses an unencrypted
connection; port 995 normally uses SSL/TLS.

This method supports authentication against multiple servers using
the syntax below:

Multiple servers all using the same port:
```php
# 'auth_pop3' configuration settings
# Where is the POP3 server
$pop3_host[] = "localhost";
$pop3_host[] = "myisp.co.uk";
# The POP3 server port
$pop3_port = "110";
```

Multiple servers with the option of different ports for each server:
```php
# 'auth_pop3' configuration settings
# Where is the POP3 server
$pop3_host[] = "localhost";
$pop3_host[] = "myisp.co.uk";
# The POP3 server ports in the same order as the hosts
$pop3_port[] = "110";
$pop3_port[] = "110";
```

Note: if you use the latter configuration then an equal number of hosts
and ports must be specified or authentication will fail.


### IMAP Authentication

Very similar in principle to the pop3 authentication.

MRBS has IMAP Authentication support. This can be used by setting
config.inc.php as follows:

```php
$auth["type"] = "imap";
```

Also you will need to change the section:

```php
# 'auth_imap' configuration settings

# Where is the IMAP server
$imap_host = "imap-server-name";
# The IMAP server port
$imap_port = "143";
```

You will almost certainly not need to change the IMAP port number.

This method supports authentication against multiple servers using
the syntax below.  It will try all the servers until a match is found
or it fails to authenticate the user.

Multiple servers all using the same port:
```php
# 'auth_imap' configuration settings
# Where is the IMAP server
$imap_host[] = "localhost";
$imap_host[] = "myisp.co.uk";
# The IMAP server port
$imap_port = "143";
```

Multiple servers with the option of different ports for each server:
```php
# 'auth_imap' configuration settings
# Where is the IMAP server
$imap_host[] = "localhost";
$imap_host[] = "myisp.co.uk";
# The IMAP server ports in the same order as the hosts
$imap_port[] = "143";
$imap_port[] = "143";
```

Note: if you use the latter configuration then an equal number of hosts
and ports must be specified or authentication will fail.


### LDAP Authentication

This method uses PHP's LDAP extension which must be compiled into PHP
or installed and loaded as a plugin extension in your php.ini.

This method can be used by setting config.inc.php as follows:

```php
$auth["type"] = "ldap";
```

Also you will need to change the section:

```php
# 'auth_ldap' configuration settings
# Where is the LDAP server
$ldap_host = "localhost";
# If you have a non-standard LDAP port, you can define it here
```
#$ldap_port = 389;
```php
# If you want to use LDAP v3, change the following to true
$ldap_v3 = false;
# If you want to use TLS, change following to true
$ldap_tls = false;
# LDAP base distinguish name
# See AUTHENTICATION.md for details on checking multiple base DNs
$ldap_base_dn = "ou=organizationalunit,dc=my-domain,dc=com";
# Attribute within the base dn that contains the username
$ldap_user_attrib = "uid";
```

You only need to set $ldap_port if your LDAP server uses a non-standard
port.  Set `$ldap_v3 = true` to use LDAP v3.

LDAP password binds require an encrypted connection by default.  Use an
`ldaps://` host or set `$ldap_tls = true` for StartTLS.  If a trusted
deployment requires plaintext LDAP password binds, explicitly set
`$ldap_allow_insecure_auth = true` in `config.inc.php`.  This exposes passwords
to anyone able to observe the connection.  A failed requested StartTLS
connection is rejected even when plaintext authentication is allowed.

This method will attempt an authenticated bind to the ldap server using
the supplied password and a distinguished name, which is formed from the
base distinguished name, the user attribute and the user name.

This method supports multiple values for most of the configuration
parameters, including $ldap_base_dn entries and $ldap_user_attrib
values.  The authentication is attempted with each set of configuration
parameters in turn until it succeeds or it fails to authenticate the user.

Multiple base distinguished names with the same user attribute for each
base dn:
```php
# 'auth_ldap' configuration settings
# Where is the LDAP server
$ldap_host = "localhost";
# LDAP base distinguish names
$ldap_base_dn[] = "ou=People, o=myCompany, c=US";
$ldap_base_dn[] = "ou=Administrators, o=myCompany, c=US";
```
#
```php
$ldap_user_attrib = "uid";
```

Multiple base distinguished names with the option of different user attributes
for each base dn:
```php
# 'auth_ldap' configuration settings
# Where is the LDAP server
$ldap_host = "localhost";
# LDAP base distinguish names
$ldap_base_dn[] = "ou=People, o=myCompany, c=US";
$ldap_base_dn[] = "ou=Administrators, o=myCompany, c=US";
```
#
```php
$ldap_user_attrib[] = "uid";
$ldap_user_attrib[] = "cn";
```

Note: if you use the latter configuration then an equal number of base dn's
and user attributes must be specified or authentication will fail.


### NT Authentication

MRBS has Microsoft Windows NT/IIS authentication support. This can be used by
setting config.inc.php as follows:

```php
$auth["session"] = "nt";

$auth["type"] = "none";
```

Note that technically NT authentication is actually an MRBS session scheme. We
put it in this list as it is related with authentication anyway.

To add an admin, just add his user's Windows user account like this:

```php
$auth["admin"][] = "nt_username";
```

Also this scheme is fairly simple (it relies on IIS determining a user's
Windows user account identity, before allowing the user to establish a network
connection with the server) there are some requirements for it to work (these
notes are based on IIS 5.0):

- You have to configure you mrbs directory (at least) to use either
  'Basic Authentication' or 'Integrated Windows Authentication' (formerly
  called NTLM or Windows NT Challenge/Response authentication).

To enable a WWW authentication method in IIS:

In the Internet Information Services snap-in, select your site, but preferably
only mrbs directory, and open its property sheets. Select the Directory
Security property sheet. Under Anonymous Access and Authentication Control,
click Edit. In the Authentication Methods dialog box, select one or more
appropriate methods.

The simplest way is to use 'Integrated Windows Authentication' because unlike
'Basic authentication', it does not prompt users for a user name and password.
The current Windows user information on the client computer is used for the
'integrated Windows authentication'. It is also a more secure form of
authentication because the user name and password are not sent across the
network.

But if you really want your users to enter their domain username/password, you
have to select 'Basic Authentication'. The advantage of Basic authentication is
that it is part of the HTTP specification, and is supported by most browsers.
So, theoretically, you can log in with a valid domain username/password with a
non-Microsoft browser, but frankly I did not tested it. The disadvantage is
that 'Basic authentication' transmit passwords in an unencrypted form.

- To use 'Integrated Windows Authentication', you HAVE TO use the
  Microsoft browser too. Currently, only Internet Explorer, version 2.0 and
  later, supports this.
- The 'Anonymous access' must be disabled.

- If you enable both Basic and Integrated authentication, Integrated
  authentication takes precedence over Basic authentication.
- 'Integrated Windows authentication' does not work over HTTP Proxy
  connections or other firewall applications. So this scheme is more suitable
  for an Intranet, but 'Basic Authentication' should work (not tested).

All this was tested against IIS 5.0 on Windows 2000 server and Windows 2000
workstations using Internet Explorer 6.0, but this should work from IIS 4.0.


### OMNI Authentication

OMNI Authentication using Omnicron OmniHTTPd web server security features.
Very similar in principle to NT authentication.

```php
$auth["session"] = "omni";

$auth["type"] = "none";
```

Note that technically Omni authentication is actually an MRBS session scheme.
We put it in this list as it is related with authentication anyway.


### REMOTE_USER Authentication

Get user identity/password using the REMOTE_USER environment variable

To use this session scheme, set in config.inc.php:

  $auth['session']  = 'remote_user';
  $auth['type'] = 'none';

If you want to display a logout link, set in config.inc.php:

  $auth['remote_user']['logout_link'] = '/logout/link.html'


### Joomla! Authentication

Set in config.inc.php

```php
$auth['joomla']['rel_path'] = '..';   // Path to the Joomla! installation relative to MRBS.

// [Note that although in Joomla! access levels are solely used for what users are allowed to *see*, we use
// them in MRBS to determine what they can see and do, ie we map them onto MRBS user levels.  While this
// does not strictly follow the Joomla! access control model, it does make it much simpler to give users
// MRBS permissions.]

// List of Joomla! viewing access level ids that have MRBS Admin capabilities.  You can if you wish use
// the existing viewing access levels.  However we recommend creating a new access level, eg
// "MRBS Administrator" and assigning that to user groups, as it will then be clearer which groups
// have what kind of access to MRBS.
$auth['joomla']['admin_access_levels'] = array(); // Can either be a single integer, or an array of integers.
// As above, but for ordinary user rights.  Create for example a viewing access level called "MRBS User"
// and assign that level to user groups as appropriate.
$auth['joomla']['user_access_levels'] = array(); // Can either be a single integer, or an array of integers.
```


### WordPress Authentication

Set in config.inc.php

```php
$auth['session'] = 'wordpress';
$auth['type'] = 'wordpress';
$auth['wordpress']['rel_path'] = '..';   // Path to the WordPress installation relative to MRBS.
// List of WordPress roles that have MRBS Admin capabilities.  The default is 'administrator'.
// Note that these role names are the keys used to store the name, which are typically in lower case
// English, eg 'administrator', and not the values which are displayed on the dashboard form, which will
// generally start with a capital and be translated, eg 'Administrator' or 'Administrateur' (French),
// depending on the site language you have chosen for WordPress.
// You can define more than one WordPress role that maps to the MRBS Admin role by using
// an array.   The comment below assumes that you have created a new WordPress role (probably by using
// a WordPress plugin) called "MRBS Admin", which will typically (depending on the plugin) have a key of
// 'mrbs_admin', and that you assigned that role to those users that you want to be MRBS admins.
$auth['wordpress']['admin_roles'] = 'administrator';  // can also be an array, eg = array('administrator', 'mrbs_admin');
// List of WordPress roles that have MRBS User capabilities.  This allows you to have some WordPress users
// who are authorised to use MRBS and some who are not.
$auth['wordpress']['user_roles'] = array('subscriber', 'contributor', 'author', 'editor', 'administrator');
```

Then in your WordPress wp-config.php file set:

```php
// Define cookie paths so that login cookies can be shared with MRBS
$domain_name = 'example.com';  // Set to your domain name
```
define('COOKIEPATH', '/');
define('SITECOOKIEPATH', '/');
```php
// In the definition below the '.' is necessary for older browsers (see
// http://php.net/manual/en/function.setcookie.php).
```
define('COOKIE_DOMAIN', ".$domain_name");
define('COOKIEHASH', md5($domain_name));


### SAML Authentication

Set in config.inc.php

```php
$auth['type'] = 'saml';
$auth['session'] = 'saml';
$auth['saml']['ssp_path'] = '/opt/simplesamlphp';
$auth['saml']['authsource'] = 'default-sp';
$auth['saml']['attr']['username'] = 'sAMAccountName';
$auth['saml']['attr']['mail'] = 'mail';
$auth['saml']['admin']['memberOf'] = ['CN=Domain Admins,CN=Users,DC=example,DC=com'];
// Optional access control filter
$auth['saml']['user']['memberOf'] = ['CN=Calendar Users,CN=Users,DC=example,DC=com'];
```

This scheme assumes that you've already configured SimpleSamlPhp, that
you have configured oid2name mapping, and that you have set up aliases
in your webserver so that SimpleSamlPhp can handle incoming assertions.
Refer to the SimpleSamlPhp documentation for more information on how to
do that.

https://simplesamlphp.org/docs/stable/simplesamlphp-install
https://simplesamlphp.org/docs/stable/simplesamlphp-sp


### Wix Authentication

See wix/README


## External Authentication Programs Configuration


### Encrypted password authentication

crypt_passwd.pl is a short Perl script, which can be used to demonstrate
how the "ext" authentication provider works.

It utilises uses a file containing usernames and their encrypted passwords.

config.inc.php should be changed to have a section that reads something like:

```php
$auth["type"] = "ext";

$auth["prog"] = "../crypt_passwd.pl";
$auth["params"] = "/etc/httpd/mrbs_passwd #USERNAME# #PASSWORD#";
```

As you can see the crypt_passwd.pl script takes 3 parameters.

The first parameter is the filename of the password file.
It must be readable by the user which PHP is running as, which is usually the
user the web server is running as. The password file must consist of pairs of
username and encrypted password, separated by a colon. See crypt_passwd.example
for an example password file.

NOTE: Under Unix, make sure crypt_passwd.pl has execution rights: 'chmod +x
crypt_passwd.pl'


### PAM Authentication

In case your Unix system uses PAM (especially Linux, but also SUN Solaris)
you might try the script auth_pam.pl. This script takes two two parameters -
the user name and the user password.

This perl script requires Authen::PAM.

The script has to be run as SUID. Therefore you should take some precautions
to not undermine your system's security. Change the group of the script to that
of your Web Server (for Apache this is normally nobody or apache) and don't
make it readable and executable to anybody else, eg.:

chgrp nobody auth_pam.pl

The script has to be run SUID and has to be executed by sperl:

chmod 4750 auth_pam.pl

The first line (#!/usr/bin/sperl5.6.0) says where sperl is located on
your system. Please adapt this for your needs.

Now add the configuration to web/config.inc.php in your MRBS directory.
This looks as follows (adapt the path to auth_pam.pl according to your
your configuration):

```php
$auth["realm"] = "MY REALM";

$auth["type"] = "ext";
$auth["prog"] = "/var/www/html/mrbs/auth_pam.pl";
$auth["params"] = "#USERNAME# #PASSWORD#";
```

That's it.

Note that this has been only tested with Red Hat 7.x. Feedback on whether this
works on other systems ( eg. Solaris) is appreciated.

## Creating a new authentication scheme

Authentication classes are responsible for validating user/password pairs.
They must not attempt to communicate with the user.

Adding support for a new authentication service not yet supported by MRBS can
be done using one of the two following techniques:

### Adding a PHP class

You must create a new filed called "web/lib/MRBS/Auth/AuthXxx.php".

It will be configured by setting in config.inc.php:

```php
$auth["type"] = "xxx";
```

Underscores in the config variable need a CamelCase name.  For example

```php
$auth["type"] = "xxx_yyy";
```

requires a file called AuthXxxYyy.php

The class should extend \MRBS\Auth\Auth

### Using an external program

External authentication programs are invoked via the internal PHP configuration
proxy class called "AuthExt".

The external program must take the username, password, and possibly other
values as parameters. Its exit code must be a zero for "OK", and anything else
for "not OK".

AuthExt takes the following parameters in config.inc.php:

```php
$auth["type"] = "ext";

$auth["prog"] = "the_pathname_of_your_program";
$auth["params"] = ["the", "arguments", "your", "program", "needs"];
```

AuthExt constructs an argument array, replacing placeholders within each
argument:

```php
$command = [$auth["prog"], ...$auth["params"]];
```

On PHP 7.4 and later this is run directly with proc_open(), without a shell.
On earlier PHP versions it is converted to an escaped command line for exec();
on Windows, the version requirements described above apply.

For arguments containing spaces, use the array form of $auth["params"].

The "nw" scheme (Netware) is a variant of "ext", implemented by the class
"AuthNw" which extends AuthExt.  It runs the program as

```php
$command = [$auth["prog"], "-S", ...$auth["params"], "-U", $username];
```

and sends the password to the program on its standard input instead of in
the arguments.  There are no placeholders.  $auth["params"] is handled in
the same way as for "ext": a string is split on whitespace and is not parsed
as a shell command, so use the array form for arguments containing spaces or
shell quoting.

## Creating a new session scheme

Session classes manage the user interface for obtaining the user name and
password. They also manage the way the name and password are recorded
throughout a session.

To create a new scheme, you must create a new PHP class called
"web/lib/MRBS/Session/SessionXxx.php".

It will be configured by setting in config.inc.php:

```php
$auth["session"] = "xxx";
```

Underscores in the config variable need a CamelCase name.  For example

```php
$auth["session"] = "xxx_yyy";
```

requires a file called SessionXxxYyy.php

The session class should extend either \MRBS\Session\SessionWithLogin or
\MRBS\Session\SessionWithoutLogin.

Note: Session schemes are also useful in the case where a web server enforces
its own session and authentication management. See the SessionNt.php and
session SessionOmni.php files as examples. In this case, use in combination
with authentication "none", as the real authentication is already done during
the session initiation, and needs not be done again inside MRBS.

## A little bit of history

The original version of MRBS, created by Daniel Gardner, did not have
username/password support. Each booking that was made had the IP address of the
client machine logged as the "creator" of the booking.

In this case the IP address functions as the "username".

This works well in the case where all IPs are static, and everyone is allowed
access to the system. In the wider world there are occasions where this is a
little too liberal.

To combat this MRBS 0.8 introduced authentication, initially provided by Sam
Mason <smason@mtc.ricardo.com>.

There are three levels of access in MRBS:

- Level 0 - not logged in
- Level 1 - Authenticated
- Level 2 - Administrator

The administrators are allowed to modify other people's bookings, whereas Level
1 users can only change their own. Administrators also have the ability to add
and remove rooms and areas.

With time, several alternative authentication methods were introduced.
All rely on the same basic principles:

- Each user is identified by a name.
- Each name has a corresponding password.
- The name/password pair must be valid in the authentication service
  MRBS connects to.
- Some users have additional MRBS administration rights. Their names
  are listed in the $auth["admin"] list in config.inc.php.
- It's the web site creator's responsibility to manually enter the
  names of all the users that will have administrator rights in this list.

Before accessing a restricted page, MRBS prompts the user for a name and
password. Then it connects to an authentication server, which is responsible
for deciding if the user/password pair is valid. If it is, MRBS finally grants
access to the page.

The types of authentication servers supported are: LDAP servers; NT domain
controllers; Netware servers; POP3 email servers; IMAP email servers; etc.

Still the initial authentication system had shortcomings:

- The user/password prompt relied on the HTTP basic authentication
  protocol, in a mode not supported by IIS web servers.
- MRBS was increasingly used on the Internet, where central
  authentication servers are not available in the general case.
- There was no way to log off.

In MRBS 1.2, the authentication system was restructured by Jean-François
Larvoire <jf.larvoire@sf.net>

The main change was to separate the user/password acquisition (Also called
session initiation), from its validation (called authentication).

The existing routines for querying the user identity were moved to module
session_http.inc (now SessionHttp.php). This module is left in for backwards
compatibility, but deprecated. A new session management module was introduced,
based on PHP's built-in session management. This is the one recommended now on.
It includes the ability to log off.

On the authentication side, most existing modules were carried on, with the
session code removed. A simple module, auth_config.inc (now AuthConfig.php) was
added, managing a simple list of users in config.inc.php. Eventually there will
also be another authentication module, using a table of users in the MRBS
database.


Google Workspace sign-in
========================

MRBS can offer a "Log in with Google" button on the login page, in addition to
the normal username/password form.  It uses OAuth 2.0 / OpenID Connect.  It is
a module of its own, the 'oAuth2_google' authentication type with 'oAuth2_google'
session scheme, which extend the 'db' and 'php' ones (the users are in the
MRBS users table, as with 'db').  The email address is used as the username,
so an existing user is matched by the email address stored in the users table
(the 'name' column).  Both settings are needed, and they must be the same,
otherwise MRBS stops with a configuration error:

    $auth['type']    = 'oAuth2_google';
    $auth['session'] = 'oAuth2_google';

Setting it up
-------------

1. In the Google Cloud console (APIs & Services > Credentials) create an
   "OAuth client ID" of type "Web application".  Add the following as an
   "Authorised redirect URI":

       https://your.server/mrbs/index.php

   If MRBS cannot work out its own URL, eg because it is behind a reverse proxy,
   set $url_base or $auth['oAuth2_google']['redirect_uri'].

2. Put the client ID and secret, and the domains that are allowed to log in,
   in config.inc.php, and turn the feature on.  Do not commit the secret to a
   public repository:

       $auth['type']                             = 'oAuth2_google';
       $auth['session']                          = 'oAuth2_google';
       $auth['oAuth2_google']['enable']          = true;
       $auth['oAuth2_google']['client_id']       = '1234-abcd.apps.googleusercontent.com';
       $auth['oAuth2_google']['client_secret']   = '...';
       $auth['oAuth2_google']['allowed_domains'] = 'example.com, example.org';

   Setting $auth['oAuth2_google']['enable'] back to false turns Google sign-in off
   again and everybody logs in with their password, as with the 'db' type.
   To stop using the Google module altogether, set $auth['type'] to 'db' and
   $auth['session'] to 'php'.

Who may log in
--------------

The checks are made on the server, on the ID token that Google returns, and
all of them have to pass:

- the email address is verified by Google;
- the 'hd' (hosted domain) claim is present and is one of the allowed domains.
  Only Google Workspace accounts have this claim, so an ordinary Google account
  cannot get in by using an address at one of your domains;
- the domain of the email address is one of the allowed domains.

Automatic creation of users
---------------------------

If somebody passes these checks but has no user in MRBS yet, they are
rejected unless $auth['oAuth2_google']['auto_create_users'] is true, in which case a
user is created at their first login, with the email address as the username,
the name from the Google account as the display name, and the level in
$auth['oAuth2_google']['default_level'] (0 = none, 1 = user, 2 = admin).  The
default is 0, so a new user has to be given rights by an administrator.  The
new user has no password.

The optional $auth['oAuth2_google']['auto_create_regex_filter'] restricts which
addresses are created automatically.  It is a regular expression, including
delimiters, that is matched against the whole (lower case) email address, eg:

    $auth['oAuth2_google']['auto_create_regex_filter'] = '/^[a-z]+\.[a-z]+@example\.com$/';

An address that does not match is not created, but a user who already exists
can still log in.  An invalid expression creates nobody.

Users who can only log in with Google
-------------------------------------

While $auth['oAuth2_google']['enable'] is true, a user whose username is an email
address at one of the allowed domains can ONLY log in with Google, even if they
have a password in the database.  The password is refused by the login form
(whether they type the username or the email address), and no password reset
links are sent to them or accepted from them.

Usernames that are not an email address at an allowed domain, eg
'administrator', are not affected and still log in with their password.  Keep
at least one such administrator account: if Google sign-in is misconfigured
it is the only way in, apart from setting $auth['oAuth2_google']['enable'] to false.

Limitations
-----------

- Email addresses longer than the users.name column (30 characters by default)
  cannot be used for automatically created users.  Widen the column if needed.
- Logging off from MRBS does not log you off from Google.
- Google redirects the browser back to MRBS from another site, so while Google
  sign-in is enabled MRBS issues its session cookie with SameSite=Lax rather
  than Strict, as it already does for the CAS and SAML session schemes.
