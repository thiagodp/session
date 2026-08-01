[![Packagist Version](https://img.shields.io/packagist/v/phputil/session?style=for-the-badge&color=green)](https://github.com/thiagodp/session/commits/main/)
[![GitHub License](https://img.shields.io/github/license/thiagodp/session?style=for-the-badge&color=green)](https://github.com/thiagodp/session/blob/main/LICENSE)
[![Packagist Downloads](https://img.shields.io/packagist/dt/phputil/session?style=for-the-badge&color=green)](https://packagist.org/packages/phputil/session)
[![Build](https://github.com/thiagodp/session/actions/workflows/ci.yml/badge.svg?style=for-the-badge&color=green)](https://github.com/thiagodp/session/actions)


# phputil\session

> A better session abstraction for PHP

❓ Looking for the old library? See [README_OLD.md](README_OLD.md)


## Features

- 🧩 Easy-to-use, extensible API.
- 💡 Manages session expiration for you - cookies and data.
- 📦 Different session storages provided (memory, JSON file, MySQL, PostgreSQL, SQLite).
- 🛡️ Unit tested, statically verified, created with security in mind.

## Installation

> Requires PHP 8.3+ and Composer

```bash
composer require phputil/session
```

👉 _Feel free to give a star (⭐) if it is useful for you._

## Basic usage

Creating a new session and saving some data:

```php
$manager = createSessionManager(); // Your function, more on this later

// Gets the current session. If it not exists, creates a new session object.
$session = $manager->getCurrent() ?? $manager->create();
// You can also get the current session AFTER deleting expired ones. If it not exists, creates a new session object.
// $session = $manager->getCurrent( Cleaning::DELETE ) ?? $manager->create();

echo 'Current session id: ', $session->sid, "\n";

// A session has a 'data' array to store anything you need
$session->data[ 'user' ] = [ 'name' => 'John Doe', 'id' => 123 ];
$session->data[ 'admin' ] = false;

// Saves the session and publishes its cookie
$session = $manager->save( $session ); // Save() returns a new, updated session object

echo 'Session updated at: ', date( 'Y-m-d H:i:s', $session->update ), "\n";
```

Regenerating the session id without changing its data:

```php
$session = $manager->regenerateId( $session->sid ); // Returns a new Session object
```

Destroying an existing session:

```php
$manager->destroy( $session ); // Removes the session data and expires its cookie
```

To creating a session manager, you can pick the needed implementations:

```php
use \phputil\session\{SessionManager, PdoBasedStorage, CookieBasedIdTransporter};

function createSessionManager(): SessionManager {

    return new SessionManager(
        // PDO-based storage for sessions
        new PdoBasedStorage( new \PDO( 'mysql:dbname=mydb;host=localhost;charset=utf8', 'user', 'password' ) ),
        // Session cookies for transporting session ids
        new CookieBasedIdTransporter( 'sid' ), // use "sid" as the session cookie name
    );
}
```

### Session expiration

When creating a session, you can define how many **seconds** it will last:

```php
const SESSION_DURATION_SECONDS = 60 * 60 * 24; // one day

$session = $manager->create( SESSION_DURATION_SECONDS );
```

But usually you will only create a session if it does _not_ exist:

```php
$session = $manager->getCurrent() ?: $manager->create( SESSION_DURATION_SECONDS );
```

⚠️ The session cookie will only be published when the session is saved:

```php
$manager->save( $session ); // Saves the session in the storage and publishes its cookie if needed
```

If can also define the cookie options:

```php
use \phputil\session\CookieOptions;

$options = CookieOptions::create()
    ->withDomain( 'app.example.com' )
    ->withSameSite( 'Strict' ); // By default, it's 'Lax'

$manager->save( $session, $options );
```

### Expired sessions

A session can expire because its cookie (or other transport) has expired or because its `expiration` value is prior or equal to the current time. When a cookie expires, the browser deletes it and the `Cookie` header is not sent to the server anymore. Thus, the session id is gone, but the storage still keeps the session data. Therefore, it can be useful to delete expired sessions from time to time.


This library lets you to decide _when_ and _what_ to do with expired sessions. For instance, you can **delete** or **inactivate** expired sessions - that is, set their `active` value to `0`. Some applications do not need to keep expired sessions stored, while others do (_e.g._ for security reasons). Some applications can delete expired sessions on every request, while others cannot.

#### In a specific moment

> 👉 Usually that is the recommend way. Make sure to analyze the best moment for your application.

For instance, when a user logs in:
```php
// Deleting
$count = $manager->deleteExpired();
log( $count . ' sessions deleted.' );

// Inactivating
$count = $manager->inactivateExpired();
log( $count . ' sessions inactivated.' );
```

#### On every request

```php
// Deleting when getting the current session
$session = $manager->getCurrent( Cleaning::DELETE ) ?? $manager->create();

// Inactivating when getting the current session
$session = $manager->getCurrent( Cleaning::INACTIVATE ) ?? $manager->create();
```

ℹ️ Calling `getCurrent()` without arguments is the same as calling `getCurrent( Cleaning::NONE )`, that does not remove expired sessions.


## Security

### Notes

- This library follows security recommendations from the [Open Worldwide Application Security Project (OWASP)](https://owasp.org/).
- By default:
  - All session ids are 256-bit, cryptographically secure.
  - All session cookies are `httpOnly=1`, `SameSite=Lax`.
  - It detects HTTPS usage for defining cookies with `Secure=1`.
  - The session cookie name is `sid`.
- This library allows to customize all the security options on its methods and classes.

### Recommendations

- Keep your session expiration as short as possible.
  - ℹ️ Tip: you can define the session expiration when creating a session: `$manager->create( SESSION_EXPIRATION_SECONDS );`
- Make sure to regenerate the session id after a user login.
  - ℹ️ Tip: `$session = $manager->regenerateId( $session->sid );`
- Read [OWASP's Session Management Testing](https://owasp.org/www-project-web-security-testing-guide/latest/4-Web_Application_Security_Testing/06-Session_Management_Testing/) for information about good practices to follow.


## API

### Overview

```
+-----------------+                      +---------+
| SessionManager  |- - - handles - - - ->| Session |<- - -+
+-----------------+                      +---------+      |
     |                                                    |
     |                                                  stores
     |                                                    |
     |                                                    |
     |                                      +-----------------+
     |                                      | << interface >> |
     +----stores sessions using a---------->|     Storage     |
     |                                      +-----------------+
     |
     |                                      +-----------------+
     |                                      | << interface >> |
     +----transports session ids using a--->|  IdTransporter  |
     |                                      +-----------------+
     |
     |                                      +-----------------+
     |                                      | << interface >> |
     +----generates ids using a------------>|   IdGenerator   |
     |                                      +-----------------+
     |
     |                                      +-----------------+
     |                                      | << interface >> |
     +----gets the current time using a---->|     Clock       |
                                            +-----------------+
```

Basic types:

| Name               | Description                              |
|--------------------|------------------------------------------|
| `Session`          | Session data                             |
| `SessionManager`   | Perform session operations               |
| `Storage`          | Interface for storing sessions           |
| `IdTransporter`    | Interface for transporting session ids   |
| `IdGenerator`      | Interface for generating session ids     |
| `Clock`            | Interface for providing the current time |


`SessionManager`'s constructor:

```php
function __construct(
    Storage $storage,
    IdTransporter $idTransporter = new CookieBasedIdTransporter(),
    IdGenerator $idGenerator = new SecureIdGenerator(),
    Clock $clock = new SystemClock(),
)
```


### Provided implementations

#### `Clock` interface

- `SystemClock` uses PHP's `time()` function to return the OS' current timestamp.
- `FrozenClock` lets you define the current timestamp, for testing purposes.

#### `IdGenerator` interface

- `SecureIdGenerator` produces a cryptographically secure hash for session ids.
- `FakeIdGenerator` lets you define the hash, for testing purposes.

#### `IdTransporter` interface

- `CookieBasedIdTransporter` uses cookies for transporting session ids.
- `FakeIdTransporter` lets you define the id, for testing purposes.

#### `Storage` interface

- `MemoryStorage` keeps sessions in memory. Useful for testing purposes.
- `JsonStorage` uses a single JSON file to store all the sessions. Useful for toy problems or testing purposes.
- `PdoBasedStorage` uses PHP's [PDO](https://www.php.net/manual/en/book.pdo.php) for storing sessions in a database.


### Exceptions

```
+------------------+
| SessionException |
+--------^---------+
        /_\
         |
         |         +------------------+
         +---------| StorageException |
         |         +------------------+
         |
         |         +-----------------+
         +---------| SchemaException |
         |         +-----------------+
         |
         |         +----------------------+
         +---------| IdTransportException |
                   +----------------------+
```

| Exception                   | Description                           | Inherits from       | Thrown by                        |
|-----------------------------|---------------------------------------|---------------------|----------------------------------|
| `SessionException`          | Base exception for session operations | `\RuntimeException` | `SessionManager`                 |
| `StorageException`          | Session storage exception             | `SessionException`  | `Storage` implementations        |
| `SchemaException`           | Session storage schema exception      | `SessionException`  | `SchemaAdapter` implementations  |
| `IdTransportException`      | Id transport exception                | `SessionException`  | `IdTransporter` implementations  |

ℹ️ Your application can catch `SessionException` for any exceptions thrown by this library.


### `SchemaAdapter`

Although SQL is a common language for queries, schema definition varies according to the database provider. To acknowledge that, this library provides the interface `SchemaAdapter` and some implementations for common databases (MySQL, PostgreSQL, SQLite):

```
+------------------------------------------+
|            << interface >>               |
|             SchemaAdapter                |
+------------------------------------------+                         +---------------+
| + migrate( schema: SessionSchema ): void |- - - - uses a - - - - ->| SessionSchema |
+-------------------^----------------------+                         +---------------+
                   /_\
                    |
+----------------------------------------------------+
|           PdoBasedSchemaAdapter                    |
+----------------------------------------------------+                 +-----+
| # getMigrationSQL( schema: SessionSchema ): string |- - - uses - - ->| PDO |
+-------------------^--------------------------------+                 +-----+
                   /_\
                    |         +--------------------+
                    +---------| MySqlSchemaAdapter |
                    |         +--------------------+
                    |
                    |         +-------------------------+
                    +---------| PostgreSqlSchemaAdapter |
                    |         +-------------------------+
                    |
                    |         +---------------------+
                    +---------| SqliteSchemaAdapter |
                              +---------------------+
```

Details:

- `SessionSchema` keeps the table name and field names. You can change it to adapt to your application, without having to write SQL (DDL) commands.
- `SchemaAdapter` changes your database schema to include the session table.

Provided implementations:

- `MySqlSchemaAdapter` for MySql and MariaDB;
- `PostgreSqlSchemaAdapter` for PostgreSQL;
- `SqliteSchemaAdapter` for SQLite.

ℹ️ All the schema adapters only create the session table if it does not exist.

Usage example:

```php
$pdo = new PDO( 'mysql:dbname=example;host=localhost;charset=utf8', 'user', 'pass' );
$adapter = new MySqlSchemaAdapter( $pdo );

try {
    $adapter->migrate(); // Empty call for the default table schema
} catch ( SchemaException $e ) {
    die( $e->getMessage() );
}
```

Adapting the schema, if needed:

```php
$schema = new Schema();
$schema->tableName = 'my_session_table';
$schema->update = 'updated_at'; // Field name
$schema->creation = 'created_at'; // Field name
// ... etc

$adapter->migrate( $schema );
```

If you use MySQL, there is `MySqlSchema`, which contains additional properties:
- `tableCharset` that assumes `utf8mb4` by default;
- `tableCollate`, that assumes `utf8mb4_unicode_ci` by default;
- `tableEngine`, that assumes `INNODB` by default;

```php
$schema = new MySqlSchema();
// $schema->tableCharset = 'utf8mb4';
$schema->tableCollate = 'utf8mb4_0900_ai_ci'; // MySQL 8.0+
$schema->tableEngine = 'MEMORY';
// ... etc
```

## Useful questions

> Questions you may want to ask

❓ _How can I create an adapter for another database (e.g. Redis) ?_

Just implement the `Storage` interface. If the database needs a schema, implement the `SchemaAdapter` too.

❓ _My application needs a relationship between the session table and a user table. How can I change the schema?_

Implement a `SchemaAdapter`. If your application uses PDO for database connection, you can extend `PdoBasedSchemaAdapter`. Take a look at the existing implementations for reference.

❓ _Does my custom schema adapter need to create the database?_

No, just the session table. The database must be created by your application.


## Tips

1. The session `expiration` can be used to postpone the session, aiming to avoid the user to login again soon (better UX). Example:
    ```php
    if ( $session->minutesToExpire() <= 5 ) {
        $secondsToPostpone = 15 * 60; // 15 minutes
        $manager->postpone( $session, $secondsToPostpone );
    }
    // continue...
    ```

2. If you need to detect user inactivity (and frequent storage updates are not a problem), the session's `update` value can be modified on every request. For instance, to force a logout if the user is inactive for 15 minutes and the session expiration is longer than that:
    ```php
    $now = \time();
    $minutesSinceLastActivity = $session->minutesSinceUpdate( $now );

    // Updates the last activity
    $session->touch( $now );

    if ( $minutesSinceLastActivity > 15 ) {

        // Performs a logout keeping the session data (see the login ahead)
        $session->setData( 'is_logged_in', false );
        $manager->save( $session );

        // Redirect the user to the login page
        \header( 'Location: /login' );
        die();
    }

    // Later in the login
    // ...
    // if ( $credentialsAreCorrect ) {
    //
    //     if ( $session->getData( 'user_id' ) == $user->id ) { // Same User as before?
    //         $session->setData( 'is_logged_in', true ); // Just updates the flag
    //     } else { // Different user
    //         $manager->destroy( $session );
    //         $session = $manager->create( SECONDS_TO_EXPIRE );
    //
    //         $session->setData( 'is_logged_in', true );
    //         $session->setData( 'user_id', $user->id );
    //         // ...
    //     }
    //     $manager->save( $session );
    // }
    ```


## Testing

This project's [`spec/docker-compose.yml`](spec/docker-compose.yml) defines a container with MySQL and PostgreSQL so that you don't need to install them in your machine to run the tests. To avoiding port conflicts MySQL runs in port `3307` (instead of `3306`) and PostgreSQL in `5433` (instead of `5432`).

### Prerequisites

0. Linux or Windows Subsystem for Linux (it may also work on MacOS, but it was not tested).
1. Make sure you have **Docker** and **docker-compose** installed.
2. Make sure that you have these PHP extensions installed, and enabled in your `php.ini` file:
- `pdo`
- `pdo_sqlite`
- `pdo_mysql`
- `pdo_pqsql`

### Running

> 👉 All these commands must be run in the project root directory

Starting the containers - run this _once_:

```bash
composer up
```

Running the tests:

```bash
composer test
```

Finishing the containers - run this _once_:

```bash
composer down
```


## License

[MIT](LICENSE) ©️ [Thiago Delgado Pinto](https://github.com/thiagodp)