# phputil/session

> 💡 A better session abstraction for PHP

Features:
- **Transport independent**: use cookies, JWT or whatever you want to transport a session id.
- **Storage independent**: use files or databases easily.
- **Extensible**: you can adapt to fit your needs.
- **Tiny**: all _Transport_ and _Storage_ implementations are in their own PHP packages - **only download what you need**.
- **Unit tested**, 100% coverage.


## Install

It requires [PHP 8.0+](https://php.net) and [Composer](https://getcomposer.org)

```bash
composer require phputil/session
```

👉 Then install at least one _Transport_ and one _Storage_.

### Extensions

- Transport:
    - [phputil/session-cookie]() - Cookie-based transport that uses native PHP cookie functions.
    - [phputil/session-cookie-router]() - Cookie-based transport that uses [phputil/router](https://github.com/thiagodp/router).
- Storage:
    - [phputil/session-file]() - File-based storage that uses native PHP functions.
    - [phputil/session-sqlite]() - PDO-based SQLite storage.
    - [phputil/session-mysql]() - PDO-based MySQL storage.


## Usage

### Example 1

_Cookie-based transport, File-based storage, both using native PHP functions._

```bash
composer require phputil/session phputil/session-cookie phputil/session-file
```

```php
require_once 'vendor/autoload.php';

use phputil\session\Session;
use phputil\session-cookie\CookieBasedTransport;
use phputil\session-file\FileBasedStorage;

$session = new Session( new CookieBasedTransport(), new FileBasedStorage() );

$sessionExists = $session->load(); // Or use load( true ) for creating a new one if it does not exist
if ( ! $sessionExists ) {
    $session->create();
    $session->setItem( 'ui-theme', 'light' );
    $session->setItem( 'user-is-logged-in', false );
}

$uiTheme = $session->getItem( 'ui-theme' );
$userIsLoggedIn = $session->getItem( 'user-is-logged-in' );
// ...

// Session will close and save automatically
```

## API

> TO-DO


## License

[LGPL-3](LICESE) ©️ [Thiago Delgado Pinto](https://github.com/thiagodp)