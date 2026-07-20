[![Packagist Version](https://img.shields.io/packagist/v/phputil/session?style=for-the-badge&color=green)](https://github.com/thiagodp/session/commits/main/)
[![GitHub License](https://img.shields.io/github/license/thiagodp/session?style=for-the-badge&color=green)](https://github.com/thiagodp/session/blob/main/LICENSE)
[![Packagist Downloads](https://img.shields.io/packagist/dt/phputil/session?style=for-the-badge&color=green)](https://packagist.org/packages/phputil/session)
[![Build](https://github.com/thiagodp/session/actions/workflows/ci.yml/badge.svg?style=for-the-badge&color=green)](https://github.com/thiagodp/cors/actions)

# phputil/session

> A better session abstraction for PHP

⚠️ Version 3.0 changes the library from an Object-Oriented version of PHP's session interface to an entirely new session abstraction. If you are looking for the old version, see [README_OLD.md](README_OLD.md).


## Introduction

PHP's sessions mix different abstractions in the same API, such as HTTP cookies, storage, Id generation, global variables, and garbage collection. Adapting or extending PHP sessions are hard and error-prone. To mitigate these problems, this project provides a new API for session handling that makes it possible to vary each abstraction individually.

## Features

- 💡 Configurable and simple to use and adapt.
- 🧩 Object-oriented, clear abstractions.
- 📦 No external dependencies.
- 🛡️ Unit-tested.

## Installation

> Requires PHP 8.3+

```bash
composer require phputil/session
```

## Overview

```text
+---------+                 +-------------+
| Session |-----handles---->| SessionData |
+---------+                 +-------------+
     |
     |
     |                                    +--------------------+
     |                                    |   <<interface>>    |
     +----generates ids using------------>| SessionIdGenerator |
     |                                    +--------------------+
     |
     |                                    +--------------------+
     |                                    |   <<interface>>    |
     +----transports session ids using--->| SessionIdTransport |
     |                                    +--------------------+
     |
     |                                    +----------------+
     |                                    |  <<interface>> |
     +----stores session data using------>| SessionStorage |
                                          +----------------+
```

A `Session` can use implementations of the these interfaces:
- `SessionIdGenerator`: Generates unique session ids.
- `SessionIdTransport`: Retrieves and sends session ids.
- `SessionStorage`: Stores session data (`SessionData`).


Example:
```php
use phputil\session\{ Session, SessionData, ActionForExpiredSessions, SecureSessionIdGenerator, CookieBasedSessionIdTransport, JsonBasedSessionStorage, SessionException };

function createSession(): Session {
    return new Session(
        // Use HTTP cookies for session transport
        new CookieBasedSessionIdTransport(),
        // Stores sessions in a single JSON file, useful for toy problems, experiments or testing purposes
        new JsonBasedSessionStorage( __DIR__ . '/sessions.json' ),
        // Default session id generator
        new SecureSessionIdGenerator(),
        // By default, expired sessions are deleted - they can also be inactivated or kept
        ActionForExpiredSessions::DELETE_ALL,
        // Default session expiration in seconds -> one day = 60 * 60 * 24 seconds = 86400 seconds
        86400,
    );
}

try {
    $session = createSession();
    $sessionData = $session->start(); // Reads/creates the session id and data

    // Session data has the "data" attribute - an array to store anything you need
    $isLoggedIn = $sessionData->data[ 'LOGGED_IN' ] ?? false;

    // Session data has the isGood() method, that returns true if the session is active and not expired.
    if ( ! $sessionData->isGood() || ! $isLoggedIn ) {
        http_response_code( 401 ); // Unauthorized
        die( 'Login required.' );
    }

    // Do whatever you need to do
    doSomething();

} catch ( SessionException $e ) {
    http_response_code( 500 ); // Internal Server Error
    die( $e->getMessage() );
}
```

## API

### Interfaces and implementations

| Interface            | Implementation (class)          | Description |
|----------------------|---------------------------------|-------------|
| `SessionIdGenerator` | `SecureSessionIdGenerator`      | Creates a cryptographically secure session id. |
|                      | `FakeSessionIdGenerator`        | Fake generator, for testing purposes only. |
| `SessionIdTransport` | `CookieBasedSessionIdTransport` | Uses HTTP cookies for transporting a session id. |
|                      | `FakeSessionIdTransport`        | Fake id handler, for testing purposes only. |
| `SessionStorage`     | `PdoBasedSessionStorage`        | [PDO](https://www.php.net/manual/pt_BR/book.pdo.php)-based session storage. |
|                      | `JsonBasedSessionStorage`       | Uses a JSON file to store sessions - useful for testing purposes or toy problems. |
|                      | `MemoryBasedSessionStorage`     | Uses memory to keep sessions - useful for testing only. |

### Exceptions

- `SessionException`: base exception, to denote any problem with a session.
- `SessionTransportException`: An exception that occurs in a `SessionIdTransport`.
- `SessionStorageException`: An exception that occurs in a `SessionStorage`.

👉 You can just catch `SessionException`.


### Everyday classes

#### `Session`

```php
```

#### `SessionData`

```
```

## License

[MIT](LICENSE) ©️ [Thiago Delgado Pinto](https://github.com/thiagodp)