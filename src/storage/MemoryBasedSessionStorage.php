<?php
declare(strict_types=1);

namespace phputil\session;

use \Override;
use \DateTime;

/**
 * Memory-based session storage. Useful for testing purposes.
 *
 * @author Thiago Delgado Pinto
 */
class MemoryBasedSessionStorage implements SessionStorage {

    /**
     * @var array<string,\phputil\session\SessionData>
     */
    public array $sessions = [];

    #[Override]
    public function read( string $sessionId ): SessionData|null {
        return $this->sessions[ $sessionId ] ?? null;
    }

    #[Override]
    public function write( string $sessionId, SessionData $data ): void {
        $this->sessions[ $sessionId ] = $data;
    }

    #[Override]
    public function delete( string $sessionId ): bool {
        if ( isset( $this->sessions[ $sessionId ] ) ) {
            unset( $this->sessions[ $sessionId ] );
            return true;
        }
        return false;
    }

    #[Override]
    public function deleteAllExpired( int $now = ALIAS_TO_NOW ): int {
        fixAliasToNow( $now );

        $count = 0;
        foreach ( $this->sessions as $key => $s ) {
            if ( $s->isExpired( $now ) ) {
                unset( $this->sessions[ $key ] );
                $count++;
            }
        }
        return $count;
    }

    #[Override]
    public function inactivateAllExpired( int $now = ALIAS_TO_NOW ): int {
        fixAliasToNow( $now );

        $count = 0;
        foreach ( $this->sessions as &$s ) {
            if ( $s->isExpired( $now ) ) {
                $s->active = false;
                $s->update = $now;
                $count++;
            }
        }
        return $count;
    }

}