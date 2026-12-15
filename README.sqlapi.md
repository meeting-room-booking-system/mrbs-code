# Database abstraction for MRBS

MRBS uses a PDO-based database abstraction with drivers for MySQL-family
databases and PostgreSQL. The minimum supported versions are MySQL, MariaDB or
Percona Server 5.5.3, and PostgreSQL 8.2. The database classes are written for
MRBS and depend on its bootstrap and supporting code.

Each call to `DBFactory::create()` creates a database connection. Within MRBS,
the `db()` helper provides access to the default connection and is defined in
`web/dbsys.inc`.

## Connecting

MRBS reads the default connection settings from configuration variables:

```php
$dbsys = 'mysql';       // 'pgsql' is also supported
$db_host = 'localhost';
$db_login = 'database user';
$db_password = 'database password';
$db_database = 'database name';
$db_persist = false;    // Persistent PDO connection; false by default
```

For a local PostgreSQL server, set `$db_host` to `localhost` to connect over
TCP, or to an empty string to use a Unix-domain socket.

After the MRBS bootstrap and configuration have been loaded, include
`dbsys.inc` and call `MRBS\db()`:

```php
require_once 'dbsys.inc';
$db = \MRBS\db();
```

If you store these settings in `config.inc.php`, ensure that the web server
cannot serve that file to clients and restrict its read access to the web
server.

To create a separate connection, use `DBFactory::create()`. The class is
`MRBS\DB\DBFactory`; use its fully qualified name or import it in your PHP
file:

```php
$db = \MRBS\DB\DBFactory::create(
    $dbsys,
    $db_host,
    $db_login,
    $db_password,
    $db_database,
    $db_persist
);
```

The arguments are the database system, host, username, password, database name,
and optional persistent-connection flag, port, and PDO driver options. The
supported system values are `mysql` and `pgsql`; `mysqli` is accepted as a
backwards-compatible alias for `mysql`. `DBFactory::create()` returns a `DB`
connection object and throws `DBException` if the requested driver is
unsupported or unavailable.

Persistent connections can increase the number of database connections held
open by PHP workers. Ensure the database server's connection limit is adequate
for the number of workers and persistent connection configurations in use.

## Executing queries

Use `command()` for non-SELECT statements and `query()` for result sets. Both
accept PDO parameters; bind values rather than interpolating them into SQL.

```php
$db->command(
    'UPDATE users SET name=? WHERE id=?',
    [$name, $id]
);

$result = $db->query(
    'SELECT id, name FROM users WHERE id=:id',
    [':id' => $id]
);
```

`command()` returns the row count reported by PDO. For MySQL, MRBS enables
`PDO::MYSQL_ATTR_FOUND_ROWS`, so this count can include matched rows that were
not changed.

Other query helpers include:

- `query1($sql, $params)` returns one integer value, or `-1` if there is no
  result or the value is `NULL`. It throws `UnexpectedValueException` if the
  value is not an integer.
- `query_array($sql, $params)` returns the values from a query selecting one
  column.
- `insert_id($table, $field)` returns the ID of an auto-increment or serial
  field from the most recent insert. Supply the table and field names so the
  method can work with both database drivers.
- `quote($identifier)` quotes a table or column identifier. It is not a
  substitute for binding values as query parameters.
- `error()` returns the error message reported by PDO for the connection.
  Database operation failures are normally raised as `DBException`.

## Transactions

Use `begin()`, `commit()` and `rollback()` to control a transaction. Calling
`begin()` while a transaction is already active is a no-op. By default, the
connection's transaction isolation level is used; pass `true` to `begin()` to
request `READ COMMITTED` isolation for that transaction.

```php
$db->begin();
try {
    // Run related database operations.
    $db->commit();
} catch (Throwable $error) {
    $db->rollback();
    throw $error;
}
```

`inTransaction()` reports whether the connection currently has an active
transaction.

## Advisory locks

`mutex_lock($name)` and `mutex_unlock($name)` acquire and release named
database advisory locks. These are not table locks: they coordinate only code
that requests the same lock name. They are separate from SQL transactions.

The MySQL implementation waits up to 20 seconds to acquire a lock and returns
`false` if it cannot. The PostgreSQL implementation can wait indefinitely
until the lock is acquired or the database reports an error. Multiple
simultaneous locks are not supported by every MySQL server version; for
portable code, hold no more than one lock at a time. Use `mutex_unlock()` to
release a lock, or `mutex_unlock_all()` to release all locks held by the
connection. The connection destructor also attempts to release forgotten
locks.

## SQL portability

Prefer SQL supported by both database drivers, and use the `syntax_*` helpers
when SQL syntax differs between them. Both supported database systems provide
subqueries and join syntax; avoid relying on database-specific behavior rather
than treating those features as unavailable.

Use bound parameters for values. Use `quote()` for identifiers when quoting is
necessary. For auto-incrementing keys, use `insert_id()` instead of assuming
that the generated ID is `MAX(id) + 1`; MySQL-family databases use
`AUTO_INCREMENT`, while PostgreSQL uses `SERIAL` or identity columns.

The database classes provide these syntax helpers:

- `syntax_limit($count, $offset)` generates a driver-specific `LIMIT` clause.
- `syntax_timestamp_to_unix($fieldname)` converts a timestamp to Unix time.
- `syntax_casesensitive_equals($fieldname, $string, &$params)` generates a
  case-sensitive equality predicate and adds its parameter.
- `syntax_caseless_contains($fieldname, $string, &$params)` generates a
  case-insensitive contains predicate and adds its parameter.
- `syntax_addcolumn_after($fieldname)` generates syntax for adding a column
  after another column where the driver supports it.
- `syntax_createtable_autoincrementcolumn()` generates the column definition
  for an auto-incrementing integer.
- `syntax_bitwise_xor()` returns the driver's bitwise XOR operator.
- `syntax_in_list($column_name, $list, &$params)` generates an `IN` predicate
  and adds the list values as parameters.
- `syntax_simple_split($fieldname, $delimiter, $part, &$params)` generates
  syntax for selecting a delimited part of a field.
- `syntax_group_array_as_string($fieldname, $delimiter)` generates syntax for
  concatenating grouped values.
- `syntax_on_duplicate_key_update($conflict_keys, $assignments,
  $has_id_column)` generates the driver-specific update clause for an upsert.
- `syntax_upsert($data, $table, &$params, $conflict_keys, $ignore_columns,
  $has_id_column)` builds a complete driver-specific upsert query and its
  parameters.

For example:

```php
$sql = 'SELECT * FROM mytable ORDER BY id' . $db->syntax_limit(100, 20);
```

For PostgreSQL, the generated clause is `LIMIT 100 OFFSET 20`. For MySQL, it
is `LIMIT 20,100`.

## `DBStatement` result methods

`query()` returns a `DBStatement`. Rows are fetched sequentially:

- `next_row()` returns the next row as a numerically indexed array, or `false`
  when there are no more rows.
- `next_row_keyed()` returns the next row as an associative array keyed by
  column name, or `false` when there are no more rows.
- `all_rows_keyed()` returns the remaining rows as an array of associative
  arrays.
- `count()` returns the PDO statement's row count. For result-producing
  statements such as `SELECT`, the value is driver-dependent; use it for
  affected-row counts only where the driver provides them.
- `num_fields()` returns the number of columns in the result.

When using `next_row_keyed()`, give calculated columns explicit aliases. For
example, use `SELECT name, COUNT(*) AS totals ...` so the result column has a
predictable key.
