<?php
declare(strict_types=1);

namespace phputil\session;

/**
 * Immutable cookie options.
 *
 * Simplifies the configuration of a cookie-based id transporter.
 *
 * @author Thiago Delgado Pinto
 */
final readonly class CookieOptions {

    /**
     *
     */
    public function __construct(
        public readonly string $domain = '',
        public readonly string $path = '',
        public readonly int $expire = 0, // 0 = when the browser closes
        public readonly bool $secure = false,
        public readonly bool $httpOnly = true,
        /** @var 'Lax'|'Strict'|'None' */
        public readonly string $sameSite = 'Lax',
    ) {
    }

    /**
     * Returns the options as an array.
     *
     * @return array{domain: string, path: string, expire: int, secure: bool, httponly: bool, samesite: 'Lax'|'Strict'|'None'}
     */
    public function toArray( bool $useSetCookieFunctionFormat = true ): array {

        if ( $useSetCookieFunctionFormat ) {
            return [
                'domain' => $this->domain,
                'path' => $this->path,
                'expire' => $this->expire,
                'secure' => $this->secure,
                'httponly' => $this->httpOnly,
                'samesite' => $this->sameSite,
            ];
        }

        return [
            'domain' => $this->domain,
            'path' => $this->path,
            'expire' => $this->expire,
            'secure' => $this->secure,
            'httpOnly' => $this->httpOnly,
            'sameSite' => $this->sameSite,
        ];
    }


    /**
     * Returns the options according to the Set-Cookie header.
     */
    public function toString(): string {
        $s = [];
        if ( ! empty( $this->domain ) ) {
            $s []= 'Domain=' . $this->domain;
        }
        if ( ! empty( $this->path ) ) {
            $s []= 'Path=' . $this->path;
        }
        if ( $this->expire != 0 ) {
            $s []= 'Max-Age=' . $this->expire;
        }
        if ( in_array( strtolower( $this->sameSite ), [ 'lax', 'strict', 'none' ] ) ) {
            $s []= 'SameSite=' . $this->sameSite;
        }
        if ( $this->httpOnly ) {
            $s []= 'HttpOnly';
        }
        if ( $this->secure ) {
            $s []= 'Secure';
        }
        return implode( '; ', $s );
    }

    //
    // Builder-style methods
    //

    public static function create(): static {
        return new static();
    }

    public function withDomain( string $domain ): static {
        return new CookieOptions( $domain, $this->path, $this->expire, $this->secure, $this->httpOnly, $this->sameSite );
    }

    public function withPath( string $path ): static {
        return new CookieOptions( $this->domain, $path, $this->expire, $this->secure, $this->httpOnly, $this->sameSite );
    }

    public function withExpire( int $expire ): static {
        return new CookieOptions( $this->domain, $this->path, $expire, $this->secure, $this->httpOnly, $this->sameSite );
    }

    public function withSecure( bool $secure ): static {
        return new CookieOptions( $this->domain, $this->path, $this->expire, $secure, $this->httpOnly, $this->sameSite );
    }

    public function withHttpOnly( bool $httpOnly ): static {
        return new CookieOptions( $this->domain, $this->path, $this->expire, $this->secure, $httpOnly, $this->sameSite );
    }

    /**
     * Defines the 'sameSite' attribute.
     *
     * @param 'Lax'|'Strict'|'None' $value
     * @return static
     */
    public function withSameSite( string $sameSite ): static {
        return new CookieOptions( $this->domain, $this->path, $this->expire, $this->secure, $this->httpOnly, $sameSite );
    }

    public function clone(): static {
        return new CookieOptions( $this->domain, $this->path, $this->expire, $this->secure, $this->httpOnly, $this->sameSite );
    }

}