<?php
declare(strict_types=1);

namespace phputil\session;

use \Override;

/**
 * JSON-based session storage.
 *
 * It uses a single JSON file to store all the sessions.
 * Useful for toy problems or testing purposes.
 *
 * @author Thiago Delgado Pinto
 */
class JsonBasedSessionStorage implements SessionStorage {

    protected ?array $objects = null;

    public function __construct(
        public readonly string $filePath
    ) {
    }

    #[Override]
    public function read( string $sessionId ): SessionData|null {

        if ( $this->objects === null ) {
            $this->objects = $this->readObjects();
        }

        $obj = $this->objects !== null ? ( $this->objects[ $sessionId ] ?? null ) : null;
        if ( $obj === null ) {
            return null;
        }
        return $this->createSessionDataFrom( $obj );
    }

    #[Override]
    public function write( string $sessionId, SessionData $data ): void {

        if ( $this->objects === null ) {
            $this->objects = $this->readObjects();
        }

        $this->objects[ $sessionId ] = $data;
        $this->writeObjects( $this->objects );
    }

    #[Override]
    public function delete( string $sessionId ): bool {

        if ( $this->objects === null ) {
            $this->objects = $this->readObjects();
        }

        $obj = $this->objects !== null ? ( $this->objects[ $sessionId ] ?? null ) : null;
        if ( $obj === null ) {
            return false;
        }
        unset( $this->objects[ $sessionId ] );

        $this->writeObjects( $this->objects );
        return true;
    }

    #[Override]
    public function deleteAllExpired( int $now = ALIAS_TO_NOW ): int {
        fixAliasToNow( $now );
        return $this->changeExpired( $now, false, true );
    }

    #[Override]
    public function inactivateAllExpired( int $now = ALIAS_TO_NOW ): int {
        fixAliasToNow( $now );
        return $this->changeExpired( $now, true, false );
    }

    //
    // Helpers
    //

    /**
     * Read objects from the JSON file.
     *
     * @return array<int,array<string,mixed>>|null
     */
    protected function readObjects(): array|null {
        $content = @file_get_contents( $this->filePath );
        if ( $content === false ) {
            return null;
        }
        return json_decode( $content, true );
    }


    /**
     * Write objects into a JSON file.
     *
     * @param array<int,array<string,mixed>> $objects
     * @return void
     *
     * @throws \phputil\session\SessionStorageException
     */
    protected function writeObjects( array $objects ): void {
        $content = json_encode( $objects );
        $ok = @file_put_contents( $this->filePath, $content ) !== false;
        if ( ! $ok ) {
            throw new SessionStorageException( 'Could not write the session to the file.' );
        }
    }

    protected function createSessionDataFrom( array $obj ): SessionData {

        $now = time();

        return new SessionData(
            $obj[ 'data' ] ?? [],
            $obj[ 'expiration' ] ?? $now,
            $obj[ 'active' ] ?? true,
            $obj[ 'creation' ] ?? $now,
            $obj[ 'update' ] ?? $now,
        );
    }

    protected function changeExpired(
        int $now = ALIAS_TO_NOW,
        bool $inactivate = false,
        bool $remove = false,
    ): int {

        $changeCount = 0;

        if ( $this->objects === null ) {
            $this->objects = $this->readObjects();
            if ( $this->objects === null ) {
                return $changeCount;
            }
        }

        foreach ( $this->objects as $key => $obj ) {

            $expiration = $obj[ 'expiration' ] ?? $now;

            if ( $now > $expiration ) {
                $changeCount++;

                if ( $inactivate ) {
                    $this->objects[ $key ][ 'update' ] = $now;
                    $this->objects[ $key ][ 'active' ] = false;
                }

                if ( $remove ) {
                    unset( $this->objects[ $key ] );
                }
            }
        }

        if ( $changeCount > 0 ) {
            $this->writeObjects( $this->objects );
        }

        return $changeCount;
    }

}