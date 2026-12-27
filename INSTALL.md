# MRBS Installation Instructions

## Requirements

MRBS works with MySQL 5.5.3 and above or PostgreSQL 8.2 and above. MySQL 5.7.5
and above, or MariaDB 10.0.2 and above, are recommended because they support
multiple locks. This allows MRBS to use a custom database session handler,
which is more secure than the standard file-based handler, easier to configure
and suitable for clustered web servers.

MRBS requires PHP 7.2.5 or later, with support for your chosen database system.
See the [PHP](https://www.php.net/), [MySQL](https://www.mysql.com/) and
[PostgreSQL](https://www.postgresql.org/) websites for information about
setting these up. You should know how to install, secure, run, maintain and
back up your chosen database system.

MRBS also requires the PHP `iconv` extension for internationalisation. The
`intl` and `mbstring` extensions are recommended.

You can run PHP either as a CGI or with a direct module interface (also called
SAPI). These servers include Apache, Microsoft Internet Information Server,
Netscape and iPlanet servers. Many other servers have support for ISAPI, the
Microsoft module interface.
You'll get better performance with PHP setup as a module.  Not only will you
not have to deal with the CGI performance hit, but you'll be able to use PHP's
database connection pooling. However, be careful that you don't exceed
the maximum number of connections allowed to your database; with connection
pooling PHP/Apache can potentially create a connection from each Apache
child server to the database.
Also many MRBS authentication schemes use basic HTTP authentication. These
don't work if you run PHP as a CGI.

If you are using PHP as an Apache module, you may want to ensure that
`MaxConnectionsPerChild` (called `MaxRequestsPerChild` in Apache versions
before 2.3.9) is not set to `0`, in case of undetected memory leaks in PHP or
MRBS. In Ubuntu 25.10, this setting is in `mpm_prefork.conf`, located in
`/etc/apache2/mods-available/`.

## Overview

The steps involved in installing MRBS are:

1. Installing the MRBS files on your web server
2. Creating the MRBS tables in your database
3. Configuring MRBS

After that you can then point your browser at MRBS and start creating areas
and rooms.


## Installing the MRBS files

To install MRBS, unpack the distribution into a temporary directory, then copy
the files in the `web` subdirectory into a directory that your web server can
access.

If you are using a remote web server, unpack the files into a temporary
directory on your local machine and upload them to a suitable directory on the
server, for example `mydomain.com/mrbs`.

If you have access to a Unix/Linux web server, an example installation might
be:

Unpack the software into a new temporary directory, something like this:

```sh
tar -xvzf ~/download/mrbs-1.7.1.tgz  # or whatever version
cd mrbs-1.7.1                        # or whatever version
```

MRBS comes with a sample configuration file, `web/config.inc.php-sample`.
Copy it to `web/config.inc.php` and configure it for your site. At a minimum,
you generally need to configure the time zone (unless your PHP configuration
already defines it), the database access details and, if you are using the
default `db` authentication type, `$url_base`.

If you are upgrading, consider copying your changes from `config.inc.php` to a
new copy of that file based on the new version's `config.inc.php-sample`.

Now install MRBS by copying the contents of the distribution's `web`
subdirectory to a location your web server can access. For example:

```sh
cp -r web /var/lib/apache/htdocs/mrbs
```

## Creating the MRBS tables in your database

### New installation

If you are using a remote web server, use your database administration program
(for example, phpMyAdmin in your control panel) to create the MRBS tables by
executing `tables.my.sql`. This assumes that you have already created a
database; if not, create one first.

If you are using a Unix/Linux web server to which you have access, the
procedure might be:

```sh
# MySQL
mysqladmin create mrbs

# PostgreSQL
createdb -E UTF8 -T template0 mrbs
```

This creates a database named `mrbs`, but you can use any name.

Create the MRBS tables using the supplied `tables.*.sql` file:

```sh
# MySQL
mysql mrbs < tables.my.sql

# PostgreSQL
psql -a -f tables.pg.sql mrbs
```

Here, `mrbs` is the name of your database. These commands create the required
tables. You may need to set table permissions; for PostgreSQL, see
`grant.pg.sql`. To delete the tables, see `destroy.pg.sql`.

The tables are now empty and ready for use.

### Upgrading

If you are upgrading from MRBS 1.2-pre3 or later, your database will be
upgraded automatically if necessary when you first run MRBS.   You will
be prompted for a database (not MRBS) username and password with rights
to create and alter tables. Otherwise, see [UPGRADE.md](UPGRADE.md).

### Multiple installations or custom table names

If you have table name conflicts or want to do a second installation and only
have access to one database, you can modify the `mrbs_` table-name prefix.

In `tables.*.sql`, change the table names and then follow the instructions
above for creating the tables in your database.

When editing `config.inc.php`, change the table-name prefix from `mrbs_` to
the value you chose, using the `$db_tbl_prefix` variable.

> **Warning:** All `.sql` files use the `mrbs_` prefix. If you change the
> prefix for your tables, edit the SQL files before using them.


### Maintenance

Be sure to back up your database regularly.
For PostgreSQL, be sure to run the "vacuum" command regularly.
You can clean out old entries from your database using the supplied SQL
scripts purge.my.sql (for MySQL) and purge.pg.sql (for PostgreSQL). Read
the comments at the top of the scripts before using them.


## Adding extra columns to the database tables

It is possible to add extra columns to the entry, repeat, room and users
tables, if you need to hold extra information about bookings, rooms and users.
For example you might want to add a column in the room table to record whether
or not a room has a coffee machine and you might want to record the phone
numbers of users. (Note that the users table is only used if you are using
the 'db' authentication scheme).   Similarly you might want to add a field
to the entry and repeat tables to record the number of participants for
a meeting.

To add extra columns, just go into your database administration tool, eg
phpMyAdmin, and add the extra columns manually.   MRBS will then recognise them
and handle them automatically, displaying the information in the lists of rooms
and users and allowing you to edit the data in the appropriate forms.

**Notes:**

1. If you are adding a field to the entry table, you must add an identical
   field to the repeat table. Otherwise, MRBS will fail with a fatal error
   when you run it.
2. Names must consist of letters, numbers or underscores. PostgreSQL names
   must begin with a letter or an underscore. MySQL allows any of those
   characters in the first position. (Although MySQL allows other characters
   in column names, MRBS restricts them to simplify the code. See the
   [technical explanation](#technical-explanation-of-the-restriction-on-column-names-for-custom-fields)
   below.)

At the moment only text, varchar, date, decimal/numeric, int, smallint and
tinyint columns are  supported, displayed as textarea, text, date, number
or checkbox fields as appropriate.  Whether a varchar is displayed as a text
or textarea input depends on its maximum length, with the breakpoint
determined by a configuration variable. Ints are treated as integer types, as
you would expect.   However smallints and tinyints are assumed to be booleans
and are displayed as checkboxes.

[Note:  smallints are assumed to be booleans because the boolean type in
PostgreSQL presents some problems in PHP when trying to process the results
of a query in a database independent way, so it is more convenient to use a
smallint instead of a boolean in PostgreSQL.]

Text descriptions are set in the config file using the $vocab_override variable
using the appropriate language(s) and with the tag room.column_name,
eg room.coffee_machine, or users.phone enabling translations to be provided.
If not present, the column name will be used for labels etc.  If you are adding
columns to the entry and repeat tables then you only need to add the
entry.column_name tags:  you don't need to add a repeat.column_name tag.

As an example, to add a field to the room table recording whether or not
there is a coffee machine, add the following column in MySQL:

```sql
coffee_machine     tinyint
```

Then add this line to the configuration file:

```php
$vocab_override['en']['room.coffee_machine'] = "Coffee machine";
```

to the config file and similarly for other languages as required.   MRBS
should then do the rest and display your coffee machine field on the room
pages.

### Custom field options

#### Dropdown lists

You can create dropdown boxes for a custom field by defining an
entry in the configuration array $select_options. For example:

```php
$select_options['entry.conference_facilities'] = array('Video',
                                                       'Telephone',
                                                       'None');
```

would define the 'conference_facilities' custom field to have three
possible values.

For custom fields only (will be extended later) it is also possible to use
an associative array for $select_options, for example:

```php
$select_options['entry.catering'] = array('c' => 'Coffee',
                                          's' => 'Sandwiches',
                                          'h' => 'Hot Lunch');
```

In this case the key (eg 'c') is stored in the database, but the value
(eg 'Coffee') is displayed and can be searched for using Search and Report.
This allows you to alter the displayed values, for example changing 'Coffee'
to 'Coffee, Tea and Biscuits', without having to alter the database.   It can also
be useful if the database table is being shared with another application.
MRBS will auto-detect whether the array is associative.

#### Mandatory fields

You can specify that a field is mandatory. This will ensure that the
user specifies a value for a field that may be empty, like a text box
or a selection, as in the previous example. For example:

```php
$is_mandatory_field['entry.conference_facilities'] = true;
```

would define the 'conference_facilities' custom field to be mandatory.
In the case of a select field, this adds an empty value to the dropdown
list.

For the entry table only, you can also specify that the field should be mandatory
only for specific areas, by setting the value to an array of area IDs. For
example:

```php
$is_mandatory_field['entry.conference_facilities'] = [1, 3];
```

would define the 'conference_facilities' custom field to be mandatory only
for the areas with ID 1 and 3. For other areas the field will exist but not
be mandatory.

Making a checkbox field mandatory is possible and requires the
checkbox to be ticked before the form can be submitted.   This can be
useful for example for requiring users to accept terms of service or
terms and conditions.

#### Private fields

You can also specify that a field is private, ensuring that the contents
are only visible to yourself and the administrators.   For example:

```php
$is_private_field['entry.refreshments'] = true;
$is_private_field['users.tel'] = true;
```

would prevent the details of your refreshments being visible to other
users - provided that private bookings are enabled.   See the section
on private bookings in systemdefaults.inc.php for more information.
Note that private fields are only supported in the entry and users tables.

#### Input validation

You can also enter regular expressions for validating text field input using
the pattern attribute.  At the moment this is limited to custom fields in the
users table.  For example the following could be used to ensure a valid US ZIP
code (you might want to have a better regex - this is just for illustration):

```php
$pattern['users.zip_code'] = "^[0-9]{5}(?:-[0-9]{4})?$";
```

You would probably also want to enter a custom error message by using
$vocab_override, with the tag consisting of "table.field.oninvalid" eg

```php
$vocab_override['users.zip_code.oninvalid']['en'] = "Please enter a valid " .
  "ZIP code, eg '12345' or '12345-6789'";
```


### Technical explanation of the restriction on column names for custom fields

MRBS uses custom column names in several contexts:

- As the column name in the database
- As part of an HTML `name` attribute for a form input
- As part of a PHP variable name
- As part of a property name in an iCalendar file

MySQL, PostgreSQL, HTML and PHP each have different rules for these names:

- **MySQL:** Most names are allowed, except that identifiers cannot contain
  ASCII NUL or a byte with a value of 255, and database, table and column names
  must not end with spaces. See the [MySQL identifier
  documentation](https://dev.mysql.com/doc/refman/8.0/en/identifiers.html).
- **PostgreSQL:** Identifiers must begin with a letter or underscore.
  Subsequent characters may be letters, underscores, digits or dollar signs.
  Dollar signs are not allowed by the SQL standard and may make applications
  less portable. See the [PostgreSQL identifier
  documentation](https://www.postgresql.org/docs/current/sql-syntax-lexical.html#SQL-SYNTAX-IDENTIFIERS).
- **PHP:** Variable names start with a letter or underscore, followed by any
  number of letters, numbers or underscores. The corresponding regular
  expression is
  `[a-zA-Z_\x7f-\xff][a-zA-Z0-9_\x7f-\xff]*`. See the [PHP variable
  documentation](https://www.php.net/manual/en/language.variables.basics.php).
- **HTML:** `id` and `name` tokens begin with a letter and may be followed by
  letters, digits, hyphens, underscores, colons or periods. See the [HTML
  specification](https://www.w3.org/TR/html401/types.html#type-cdata).
- **iCalendar:** A name consists of letters, digits and hyphens.

To avoid complications across these contexts, MRBS restricts custom field names
to letters, numbers and underscores. When MRBS uses column names in PHP and
HTML, it prefixes them with a string beginning with a letter. Underscores are
converted to hyphens when names are exported to an iCalendar file.


## Configuring MRBS

Next, you will need to create and customize the file "config.inc.php"...

First of all copy the file config.inc.php-sample to config.inc.php.  Then you
need to edit the settings in that file and add other settings as required.

As a minimum you will need to set the timezone and the database variables.
Other settings can be changed by copying lines from systemdefaults.inc.php and
areadefaults.inc.php and pasting them into config.inc.php.   Do not edit
systemdefaults.inc.php or areadefaults.inc.php as it will make it harder for
you to upgrade when new versions are released.

Note that there are two different defaults files (systemdefaults.inc.php and
areadefaults.inc.php) to draw attention to the fact that the settings in
areadefaults just determine the settings for NEW areas.   Settings for existing
areas are set using a web browser by following the "Rooms" link in MRBS.  (It
can be a little frustrating editing the area settings to find that they have no
effect on existing areas!)

### Time zone

You must set the time zone to a valid value. See the
[list of supported time zones](https://www.php.net/manual/en/timezones.php).
Don't forget to uncomment the line by removing the `//` at the beginning.
Use the time zone in which your meeting rooms are located, not the server's
time zone, if they differ.

However, if you already have bookings in your system which were made under
a different timezone (perhaps if you are upgrading from a previous version
of MRBS where the timezone wasn't set explicitly and the timezone defaulted to
that of the server) then you have two choices:

1. Set the time zone to the same as the previous time zone. This will ensure
   that all your existing bookings still appear correctly, but you will have
   to put up with some minor inconveniences. For example, "Go to Today" will
   not always show the current day for your rooms if you use MRBS when the
   rooms and the selected time zone are on different dates. The minimum and
   maximum booking lead-time settings will also be offset by the difference
   between the rooms' time zone and the selected time zone.
2. Set the time zone to the time zone of your rooms, after first correcting
   the start and end times of all existing bookings in the entry and repeat
   tables. This is not a trivial exercise, and you should back up your
   database before starting. It may not be as simple as adding or subtracting
   a fixed number of hours, because the dates when your rooms change between
   summer and winter time may differ from the dates when the previous time
   zone changed. For example, Europe and the USA change on different dates.


### Database settings

First, select your database system. Define one of the following:

```php
$dbsys = 'mysql'; // or 'pgsql'
```

Then define your database connection parameters. Set the values for:

- `$db_host`: the hostname that the database server is running on
- `$db_database`: the name of the database containing the MRBS tables
- `$db_login`: the database login username
- `$db_password`: the database login password

If you are using cPanel on your web server, include the prefix (typically
eight characters followed by an underscore) in your database name and
username. For example, `$db_database = 'abcdefgh_mrbs'`. This prefix is not
the same as the table prefix below.

If the database server and web server are the same machine, use
`$db_host = 'localhost'`. With PostgreSQL, you can instead set `$db_host = ''`
to use a Unix-domain socket.

By default, MRBS will not use PHP persistent (pooled) database connections.
Persistent connections can sometimes give better performance, but they can
also cause problems with transactions and locks.  For more details, see the [PHP documentation on persistent
connections](https://www.php.net/manual/en/features.persistent-connections.php).
Although MRBS is designed to work with persistent connections, we recommend
that you use them only if they give a significant performance boost. To enable
them, set:

```php
$db_persist = true;
```

If you want to install multiple sets of mrbs tables when only one
SQL database is available, or resolve table name conflicts, you have
to change the prefix of "mrbs_" for the tables in your database,
then set:

```php
$db_tbl_prefix = 'your_prefix_';
```


### Other settings

Review `systemdefaults.inc.php` and `areadefaults.inc.php` to see which other
configuration settings you would like to change. Copy the settings you want to
change into `config.inc.php` and edit them there. This makes upgrades easier
because your site-specific changes remain in `config.inc.php`.

Once MRBS is installed, administrators can manage common site and calendar
settings, calendar display, global booking date limits and holiday/weekend
restrictions, and booking email recipients, triggers, content and delivery
from the **System configuration** page. These settings are saved in the
database and override matching values in `config.inc.php`. The public MRBS
URL and default language can also be set there; browser language preferences
still apply unless automatic language changing is disabled in PHP. Holiday dates,
weekdays, database access, custom field definitions, advanced authentication
and mail settings, and the SMTP password remain in `config.inc.php`. The
**Defaults for new areas** page lets administrators use an existing area's
settings as the template for newly created areas; existing areas are not
changed.

There is a wide variety of settings that can be changed, including

- site identification information
- themes
- calendar settings
- booking policies
- display and time format settings
- private bookings settings
- provisional bookings settings
- authentication settings
- email settings
- language settings
- report settings
- entry types

The comments in the `systemdefaults.inc.php` and `areadefaults.inc.php` files should
explain the purpose of the various configuration variables and how to change them.
(Some settings can be set on a per-area basis through the area administration
page in MRBS. In this case, the settings in `areadefaults.inc.php` and
`config.inc.php` define the defaults for new areas.)

The Help information is held in the site_faq files, one per language.  You may well
want to customise it by editing the files.


## Changing text strings

All the text strings used by MRBS, except those on the Help page, are held in
language files such as `lang.en` or `lang.fr`. They can be overridden by the
`$vocab_override` array in the configuration file. To change a string, find
its tag in the language files and set it in `$vocab_override`. For example:

```php
$vocab_override['en']['ctrl_click'] = "Use Control-Click to select more than one computer";
```

Doing it this way, rather than editing the lang files, will mean that when you upgrade to
the next version of MRBS you will not have to re-edit the lang files.


## Internationalisation

From MRBS 1.4.6, MRBS is internationalised and uses UTF-8 throughout.
MRBS will serve all of its pages in UTF-8 and stores everything in the
database in UTF-8. This means that all languages work together.

For MRBS to use Unicode, PHP must be built with 'iconv' support
(`--with-iconv` directive), or have the `iconv` extension installed
and enabled. On Windows, if you are using PHP 5, iconv support is built-in.


## Periods

When using periods, MRBS stores bookings internally as one minute slots
starting at 1200.    If once you have had your system up and running for
a while find that you need to add a new period then you will need to
adjust the times of your existing bookings unless your new period is at
the end of the day.

The simplest example is when you want to add a new period at the start of
the day. In this case, run some SQL using phpMyAdmin or
a similar program to move all bookings one minute later.  In this example
the SQL required would be:

```sql
UPDATE mrbs_entry SET start_time=start_time+60, end_time=end_time+60;
UPDATE mrbs_repeat SET start_time=start_time+60, end_time=end_time+60,
end_date=end_date+60;
```

Replace `mrbs_` with your table prefix if necessary.

Before running this SQL you should of course backup your database.


## Multisite

MRBS can be run in multisite mode by setting this in the configuration file:

```php
$multisite = true;
```

In multisite mode a single instance of the MRBS code can serve a number of
sites. Each site has its own configuration file in the `sites/<sitename>` directory
which will override any settings in the global config file.  At a minimum
the local config file will contain a table prefix for the site, but can also
contain any other config settings including a theme and custom CSS.  The sites
are reached by specifying the site name in the query string, for example:

`index.php?site=sitename`

Individual sites can even have their own authentication methods, but note that
authentication against WordPress multisite is not supported.


## Security notes

You can configure your web server so that users cannot obtain the `.inc`
files but this is not essential, since critical files containing your
database login and password use a `.php` extension, such as `config.inc.php`.
See your web server documentation on how to do this.

There are example Apache `.htaccess` files included for different versions of
Apache, but Apache might ignore a `.htaccess` file in your MRBS directory
because of the `AllowOverride` directive in your web server configuration.
Either change `AllowOverride None` to `AllowOverride Limit`, or create a new
`<Directory>` entry containing the rules from the `.htaccess` example for your
MRBS installation. Then read the Apache documentation carefully so that you
understand the change.

You may protect `config.inc.php` so that only the web server can read it. For
example:

```sh
chown httpd config.inc.php
chmod 400 config.inc.php
```

As an added precaution it is recommended to keep the database
details in a separate file outside the web root and then include it in `config.inc.php`.
