<?php
declare(strict_types=1);

namespace phputil\session;

// use NoDiscard; // Needs PHP 8.5+

/**
 * Immutable session, with data and related behavior.
 *
 * @author Thiago Delgado Pinto
 */
readonly class Session {

    public readonly int $expiration;
    public readonly int $creation;
    public readonly int $update;

    /**
     * Constructor
     *
     * @param string  $sid                  Session id
     * @param array<string,mixed>  $data    Session data
     * @param bool $active                  Active flag
     * @param int  $expiration              Expiration in UNIX timestamp
     * @param int  $creation                Creation in UNIX timestamp
     * @param int  $update                  Update in UNIX timestamp
     */
    final public function __construct(
        public readonly string $sid,
        public readonly array $data = [],
        public readonly bool $active = true,
        ?int $expiration = null,
        ?int $creation = null,
        ?int $update = null,
    ) {
        $now = \time();
        $this->expiration = $expiration ?? $now;
        $this->creation = $creation ?? $now;
        $this->update = $update ?? $now;
    }


    /**
     * Returns `true` if the session is active and not expired, `false` otherwise.
     *
     * @param int|null $now Current timestamp. If `null`, it receives the current time.
     * @return bool
     */
    public function isGood( ?int $now = null ): bool {
        return $this->active && ! $this->isExpired( $now );
    }


    /**
     * Returns `true` if the session is expired, `false` otherwise.
     *
     * @param int|null $now Current timestamp. If `null`, it receives the current time.
     * @return bool
     */
    public function isExpired( ?int $now = null ): bool {
        $now ??= \time();
        return $now >= $this->expiration;
    }


    /**
     * Returns the seconds since the update timestamp. Useful for determining user inactivity.
     *
     * @param int|null $now
     * @return int
     */
    public function secondsSinceUpdate( ?int $now = null ): int {
        $now ??= \time();
        return $now - $this->update;
    }


    /**
     * Returns the minutes since the update timestamp. Useful for determining user inactivity.
     *
     * @param int|null $now
     * @return int
     */
    public function minutesSinceUpdate( ?int $now = null ): int {
        return \intdiv( $this->secondsSinceUpdate( $now ), 60 );
    }


    /**
     * Returns the seconds to expire.
     *
     * @param int|null $now
     * @return int
     */
    public function secondsToExpire( ?int $now = null ): int {
        $now ??= \time();
        return $now - $this->expiration;
    }


    /**
     * Returns the minutes to expire.
     *
     * @param int|null $now
     * @return int
     */
    public function minutesToExpire( ?int $now = null ): int {
        return \intdiv( $this->secondsToExpire( $now ), 60 );
    }


    /**
     * Returns the session data with the given key, or `null` if not found.
     *
     * @param string $key Key
     * @return mixed
     */
    public function getData( string $key ): mixed {
        return $this->data[ $key ] ?? null;
    }


    //
    // Builder-style methods
    //

    /**
     * Sets `data` value.
     *
     * @param array<string,mixed> $data
     * @return static
     */
    // #[NoDiscard]
    public function withData( array $data ): static {
        return new static( $this->sid, $data, $this->active, $this->expiration, $this->creation, $this->update );
    }


    /**
     * Sets `active` value.
     *
     * @param bool $value
     * @return static
     */
    // #[NoDiscard]
    public function withActive( bool $active ): static {
        return new static( $this->sid, $this->data, $active, $this->expiration, $this->creation, $this->update );
    }


    /**
     * Sets `expiration` value.
     *
     * @param int $value
     * @return static
     */
    // #[NoDiscard]
    public function withExpiration( int $expiration ): static {
        return new static( $this->sid, $this->data, $this->active, $expiration, $this->creation, $this->update );
    }


    /**
     * Sets `creation` value.
     *
     * @param int $value
     * @return static
     */
    // #[NoDiscard]
    public function withCreation( int $creation ): static {
        return new static( $this->sid, $this->data, $this->active, $this->expiration, $creation, $this->update );
    }


    /**
     * Sets `update` value.
     *
     * @param int $value
     * @return static
     */
    // #[NoDiscard]
    public function withUpdate( int $update ): static {
        return new static( $this->sid, $this->data, $this->active, $this->expiration, $this->creation, $update );
    }

    //
    // Other setter methods
    //

    /**
     * Sets a certain key of `data` with the given value.
     *
     * @param string $key Key
     * @param mixed $value Value
     * @return static
     */
    // #[NoDiscard]
    public function setData( string $key, mixed $value ): static {
        $data = $this->data; // copy
        $data[ $key ] = $value;
        return $this->withData( $data );
    }

    /**
     * Changes the `update` value.
     *
     * @param int|null $update New `update` value. If `null`, it receives the current time.
     * @return static
     */
    // #[NoDiscard]
    public function touch( ?int $update = null ): static {
        return $this->withUpdate( $update ?? \time() );
    }

    /**
     * Add the given seconds to the `expiration` value.
     *
     * @param int  $secondsToAdd Seconds to add to `expiration`.
     * @return static
     */
    // #[NoDiscard]
    public function postpone( int $secondsToAdd ): static {
        $newExpiration = $this->expiration + $secondsToAdd;
        return $this->withExpiration( $newExpiration );
    }


    /**
     * Changes `active` to false.
     *
     * @return static
     */
    // #[NoDiscard]
    public function inactivate(): static {
        return $this->withActive( false );
    }

    //
    // Conversion
    //

    /**
     * Returns the session data as an array.
     *
     * @return array{sid: string, data: array<string,mixed>, active: bool, expiration: int, creation: int, update: int}
     */
    public function toArray(): array {
        /** @var array{sid: string, data: array<string,mixed>, active: bool, expiration: int, creation: int, update: int} */
        $arr = \get_object_vars( $this );
        return $arr;
    }

    /**
     * Returns a new, a deep copy of the session.
     *
     * @return static
     */
    public function clone(): static {
        return new static( $this->sid, $this->data, $this->active, $this->expiration, $this->creation, $this->update );
    }

}