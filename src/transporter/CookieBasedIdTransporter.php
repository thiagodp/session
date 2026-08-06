<?php
declare(strict_types=1);

namespace phputil\session;

use \Closure;
use \Override;

use function setcookie;

/**
 * Cookie-based session id transporter.
 *
 * By default, it expires when the browser closes.
 *
 * @author Thiago Delgado Pinto
 */
class CookieBasedIdTransporter implements IdTransporter {

    protected bool $wasHttpsDetected = false;

    /**
     * Constructor
     *
     * @param string $cookieName Session cookie name
     * @param null|Closure(void): bool $httpsDetector Function that detects HTTPS mode. Optional.
     */
    public function __construct(
        public readonly string $cookieName = 'sid',
        protected readonly ?Closure $httpsDetector = null,
    ) {
        $this->wasHttpsDetected = $this->detectHttps();
    }

    //
    // IdTransporter
    //

    #[Override]
    public function needsPublishingOnEverySessionDataUpdate(): bool {
        return false;
    }

    #[Override]
    public function get(): string|null {
        $sessionId = $_COOKIE[ $this->cookieName ] ?? null;
        return is_string( $sessionId ) ? $sessionId : null;
    }

    #[Override]
    public function publish( string $sessionId, ?int $expiration = null, array $options = [] ): void {

        /** @var array{domain: string, path: string, expire: ?int, secure: bool, httponly: bool, samesite: 'Lax'|'Strict'|'None'}  */
        $cookieOptions = empty( $options ) ? ( new CookieOptions() )->toArray() : $options;

        $cookieOptions[ 'expire' ] = $expiration === null ? ( $cookieOptions[ 'expire' ] ?? 0 ) : $expiration;

        if ( $this->wasHttpsDetected ) {
            $cookieOptions[ 'secure' ] = true;
        }

        $ok = setcookie( $this->cookieName, $sessionId, $cookieOptions );
        if ( ! $ok ) {
            throw new IdTransportException( 'Could not write a session cookie. Please avoid any output prior to calling this method.' );
        }
    }

    #[Override]
    public function invalidate( string $sessionId, array $options = [] ): void {

        /** @var array{domain: string, path: string, expire: int, secure: bool, httponly: bool, samesite: 'Lax'|'Strict'|'None'}  */
        $cookieOptions = empty( $options ) ? ( new CookieOptions() )->toArray() : $options;

        $cookieOptions[ 'expire' ] = -1; // Force removal
        $cookieOptions[ 'httponly' ] = true; // No JS allowed

        if ( $this->wasHttpsDetected ) {
            $cookieOptions[ 'secure' ] = true;
        }

        $ok = setcookie( $this->cookieName, $sessionId, $cookieOptions );
        if ( ! $ok ) {
            throw new IdTransportException( 'Could not write a session cookie for deletion. Please avoid any output prior to calling this method.' );
        }
    }

    //
    // Other
    //

    /**
     * Detects HTTPS usage by calling the application-provided function, if provided. Otherwise, tries to detect HTTPS.
     *
     * @return bool
     */
    public function detectHttps(): bool {
        if ( $this->httpsDetector !== null ) {
            /** @phpstan-ignore-next-line */
            return \call_user_func( $this->httpsDetector );
        }
        return $this->isUsingHttps();
    }

    /**
     * Returns `true` if the current server is using HTTPS, `false` otherwise.
     *
     * @return bool
     */
    public function isUsingHttps(): bool {
        return ( $_SERVER['HTTPS'] ?? 'off' ) != 'off'
            || ( $_SERVER['SERVER_PORT'] ?? 80 ) == 443
            || ( $_SERVER['REQUEST_SCHEME'] ?? 'http' ) == 'https'
            // Behind Load Balancers like AWS ELB ?
            /** @phpstan-ignore-next-line */
            || strtolower( $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? 'http' ) == 'https'
            /** @phpstan-ignore-next-line */
            || strtolower( $_SERVER['HTTP_X_FORWARDED_SSL'] ?? 'off' ) == 'on'
            ;
    }
}
