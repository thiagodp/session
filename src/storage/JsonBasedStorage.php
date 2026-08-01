<?php
declare(strict_types=1);

namespace phputil\session;

use \Override;

use function json_encode;
use function file_put_contents;
use function file_get_contents;
use function time;

/**
 * JSON-based session storage.
 *
 * It uses a single JSON file to store all the sessions.
 * Useful for toy problems or testing purposes.
 *
 * @author Thiago Delgado Pinto
 */
class JsonBasedStorage implements Storage {

    /**
     * @var array<string,\phputil\session\Session>|null
     */
    protected ?array $objects = null;


    public function __construct(
        public readonly string $filePath,
        protected readonly Clock $clock = new SystemClock(),
    ) {
        if ( ! @file_exists( $filePath ) ) {
            if ( @file_put_contents( $filePath, '{}' ) === 0 ) {
                throw new StorageException( 'Could not create the JSON file.' );
            }
        }
    }


    #[Override]
    public function read( string $sessionId ): Session|null {

        $this->objects ??= $this->readObjects();

        if ( $this->objects === null ) {
            return null;
        }

        return $this->objects[ $sessionId ] ?? null;
    }


    #[Override]
    public function write( Session $session ): void {

        if ( $this->objects === null ) {
            $this->objects = $this->readObjects();
        }

        $this->objects[ $session->sid ] = $session;
        $this->writeObjects( $this->objects );
    }


    #[Override]
    public function updateSessionId( string $oldSessionId, string $newSessionId ): bool {

        if ( ! isset( $this->objects[ $oldSessionId ] ) ) {
            return false;
        }

        $oldSession = $this->objects[ $oldSessionId ];
        unset( $this->objects[ $oldSessionId ] );

        $newSession = new Session( $newSessionId, $oldSession->data, $oldSession->active, $oldSession->expiration, $oldSession->creation, $oldSession->update );
        $this->objects[ $newSessionId ] = $newSession;

        $this->writeObjects( $this->objects );

        return true;
    }


    #[Override]
    public function updateForPostponing( Session $s ): bool {
        $this->objects[ $s->sid ] = $s;
        $this->writeObjects( $this->objects );
        return true;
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
    public function deleteAllExpired( ?int $now = null ): int {
        $now ??= time();
        return $this->changeExpired( $now, false, true );
    }


    #[Override]
    public function inactivateAllExpired( ?int $now = null ): int {
        $now ??= time();
        return $this->changeExpired( $now, true, false );
    }

    //
    // Helpers
    //

    /**
     * Read objects from the JSON file.
     *
     * @return array<string,\phputil\session\Session>|null
     */
    protected function readObjects(): array|null {

        $content = @file_get_contents( $this->filePath );
        if ( $content === false ) {
            return null;
        }


        try {
            /** @var array<string, array{sid?: string, data?: array, active?: bool, expiration?: int, creation?: int, update?: int}> */
            // /** @phpstan-ignore-next-line */
            $arr = (array) json_decode( $content, true, 512, \JSON_THROW_ON_ERROR );
        } catch ( \Throwable $e ) {
            throw new StorageException( 'Error converting the objects from JSON: ' . $e->getMessage() );
        }

        /** @var array<string,\phputil\session\Session> */
        $objects = [];
        foreach ( $arr as $key => &$sessionArray ) {
            $objects[ $key ] = $this->createSessionFromArray( $sessionArray, $this->clock->now() );
            unset( $arr[ $key ] ); // free memory
        }

        return $objects;
    }


    /**
     * Write objects into a JSON file.
     *
     * @param array<string,\phputil\session\Session> $objects
     * @return void
     *
     * @throws \phputil\session\StorageException
     */
    protected function writeObjects( array $objects ): void {
        $content = json_encode( $objects );
        $ok = @file_put_contents( $this->filePath, $content ) !== false;
        if ( ! $ok ) {
            throw new StorageException( 'Could not write the session to the file.' );
        }
    }


    /**
     * Creates a `Session` object from an array.
     *
     * @param array{sid?: string, data?: array, active?: bool, expiration?: int, creation?: int, update?: int} $arr Input array
     * @param int|null $now Value assumed for `expiration`, `creation` and `update` when not given or invalid. Optional. By default it assumes the current timestamp.
     * @return \phputil\session\Session
     *
     * @throws \phputil\session\StorageException In case of invalid input data.
     *
     * @phpstan-ignore-next-line
     */
    public function createSessionFromArray( array $arr, ?int $now = null ): Session {

        if ( ! isset( $arr[ 'sid' ] ) || ! is_string( $arr[ 'sid' ] ) ) {
            throw new SessionException( 'The session array must have a key named "sid" with a string value.' );
        }

        $integerFrom = function( array &$a, string $key, int $default ): int {
            if ( ! isset( $a[ $key ] ) || ! is_numeric( $a[ $key ] ) ) {
                return $default;
            }
            return (int) $a[ $key ];
        };

        $now ??= \time();

        $data = ( ! isset( $arr[ 'data' ] ) || ! is_array( $arr[ 'data' ] ) ) ? [] : $arr[ 'data' ];

        $active = ( $arr[ 'active' ] ?? '0' ) == 1;

        $expiration = $integerFrom( $arr, 'expiration', $now );
        $creation = $integerFrom( $arr, 'creation', $now );
        $update = $integerFrom( $arr, 'update', $now );

        return new Session( $arr[ 'sid' ], $data, $active, $expiration, $creation, $update );
    }


    protected function changeExpired(
        ?int $now = null,
        bool $inactivate = false,
        bool $remove = false,
    ): int {

        $now ??= time();

        $changeCount = 0;

        if ( $this->objects === null ) {
            $this->objects = $this->readObjects();
            if ( $this->objects === null ) {
                return $changeCount;
            }
        }

        foreach ( $this->objects as $key => $obj ) {

            if ( $now >= $obj->expiration ) {
                $changeCount++;

                if ( $inactivate ) {
                    $this->objects[ $key ] = $obj->inactivate( $now );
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