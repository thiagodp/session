<?php
declare(strict_types=1);

namespace phputil\session;

const ALIAS_TO_NOW = -1;

function fixAliasToNow( int &$value ): void {
    if ( $value <= ALIAS_TO_NOW ) {
        $value = time();
    }
}

/**
 * Session data.
 *
 * @author Thiago Delgado Pinto
 *
 * @phpstan-consistent-constructor
 */
class SessionData {

    /**
     * Creates a new object
     *
     * @param array<string,mixed> $data Data to store in the session as an array
     * @param int $expiration           Expiration in UNIX timestamp. Optional.
     * @param bool $active              Indicates if the session is active. Sessions can be inactivated instead of being deleted. Optional.
     * @param int $creation             Creation in UNIX timestamp. Optional.
     * @param int $update               Last update in UNIX timestamp. Optional.
     */
    public function __construct(
        public array $data,
        public int $expiration = ALIAS_TO_NOW,
        public bool $active = true,
        public int $creation = ALIAS_TO_NOW,
        public int $update = ALIAS_TO_NOW,
    ) {
        fixAliasToNow( $this->expiration );
        fixAliasToNow( $this->creation );
        fixAliasToNow( $this->update );
    }


    /**
     * Returns `true` if the session is active and not expired, `false` otherwise.
     * @param int $now Current UNIX timestamp. Optional.
     * @return bool
     */
    public function isGood( int $now = ALIAS_TO_NOW ): bool {
        fixAliasToNow( $now );
        return $this->active && ! $this->isExpired( $now );
    }

    /**
     * Returns `true` if the session is expired, `false` otherwise.
     * @param int $now
     * @return bool
     */
    public function isExpired( int $now = ALIAS_TO_NOW ): bool {
        fixAliasToNow( $now );
        return $now > $this->expiration;
    }

    public function clone(): static {
        return new static(
            $this->data, // copy
            $this->expiration,
            $this->active,
            $this->creation,
            $this->update,
        );
    }

}
