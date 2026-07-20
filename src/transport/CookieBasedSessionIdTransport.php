<?php
declare(strict_types=1);

namespace phputil\session;

use \Override;

/**
 * Cookie-based session id handler.
 *
 * @author Thiago Delgado Pinto
 */
class CookieBasedSessionIdTransport implements SessionIdTransport {

    public function __construct(
        public readonly string $cookieName = 'sid'
    ) {
    }

    #[Override]
    public function read(): string|null {
        return $_COOKIE[ $this->cookieName ] ?? null;
    }

    #[Override]
    public function write( string $id, int $expiration, array $options = [] ): void {

        $ok = \setcookie(
            $this->cookieName,
            $id,
            $expiration,
            $options[ 'path' ] ?? '',
            $options[ 'domain' ] ?? '',
            $options[ 'secure' ] ?? false,
            true // Always HTTP only
        );

        if ( ! $ok ) {
            throw new SessionTransportException( 'Could not write a session cookie. Please avoid any output prior to calling this method.' );
        }
    }

    #[Override]
    public function delete( string $id, array $options = [] ): void {

        $ok = \setcookie(
            $this->cookieName,
            $id,
            -1, // Aims to force removal by the client
            $options[ 'path' ] ?? '',
            $options[ 'domain' ] ?? '',
            $options[ 'secure' ] ?? false,
            true // Always HTTP only
        );

        if ( ! $ok ) {
            throw new SessionTransportException( 'Could not write a session cookie for deletion. Please avoid any output prior to calling this method.' );
        }
    }

}