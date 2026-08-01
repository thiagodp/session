<?php
declare(strict_types=1);

namespace phputil\session;

use \Override;

/**
 * Memory-based session storage. Useful for testing purposes.
 *
 * @author Thiago Delgado Pinto
 */
class MemoryBasedStorage implements Storage {

    /**
     * @var array<string, \phputil\session\Session>
     */
    public array $sessions = [];

    //
    // Storage
    //

    #[Override]
    public function read( string $sessionId ): Session|null {
        return $this->sessions[ $sessionId ] ?? null;
    }


    #[Override]
    public function write( Session $session ): void {
        $this->sessions[ $session->sid ] = $session;
    }


    #[Override]
    public function updateSessionId( string $oldSessionId, string $newSessionId ): bool {

        if ( ! isset( $this->sessions[ $oldSessionId ] ) ) {
            return false;
        }

        $oldSession = $this->sessions[ $oldSessionId ];
        unset( $this->sessions[ $oldSessionId ] );

        $newSession = new Session( $newSessionId, $oldSession->data, $oldSession->active, $oldSession->expiration, $oldSession->creation, $oldSession->update );
        $this->sessions[ $newSessionId ] = $newSession;

        return true;
    }


    #[Override]
    public function updateForPostponing( Session $s ): bool {
        $this->sessions[ $s->sid ] = $s;
        return true;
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
    public function deleteAllExpired( ?int $now = null ): int {
        $now ??= \time();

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
    public function inactivateAllExpired( ?int $now = null ): int {
        $now ??= \time();

        $count = 0;
        foreach ( $this->sessions as $s ) {
            if ( $s->isExpired( $now ) ) {

                $newS = new Session( $s->sid, $s->data, false, $s->expiration, $s->creation, $now );
                $this->sessions[ $s->sid ] = $newS;

                $count++;
            }
        }
        return $count;
    }

}