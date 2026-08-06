<?php
declare(strict_types=1);

namespace phputil\session;

/**
 * Simplifies the configuration of a cookie-based id transporter.
 *
 * @author Thiago Delgado Pinto
 */
final class CookieOptions {

    public string $domain = '';
    public string $path = '';
    public int $expire = 0; // 0 = when the browser closes
    public bool $secure = false;
    public bool $httpOnly = true;

    /** @var 'Lax'|'Strict'|'None' */
    public string $sameSite = 'Lax';

    /**
     * Returns the options as an array.
     *
     * @return array{domain: string, path: string, expire: int, secure: bool, httponly: bool, samesite: 'Lax'|'Strict'|'None'}
     */
    public function toArray(): array {
        return [
            'domain' => $this->domain,
            'path' => $this->path,
            'expire' => $this->expire,
            'secure' => $this->secure,
            'httponly' => $this->httpOnly,
            'samesite' => $this->sameSite,
        ];
    }

    //
    // Builder-style methods
    //

    public static function create(): static {
        return new static();
    }

    public function withDomain( string $value ): static {
        $this->domain = $value;
        return $this;
    }

    public function withPath( string $value ): static {
        $this->path = $value;
        return $this;
    }

    public function withExpire( int $value ): static {
        $this->expire = $value;
        return $this;
    }

    public function withSecure( bool $value ): static {
        $this->secure = $value;
        return $this;
    }

    public function withHttpOnly( bool $value ): static {
        $this->httpOnly = $value;
        return $this;
    }

    /**
     * Defines the 'sameSite' attribute.
     *
     * @param 'Lax'|'Strict'|'None' $value
     * @return static
     */
    public function withSameSite( string $value ): static {
        $this->sameSite = $value;
        return $this;
    }
}