<?php
namespace phputil\session;

class InMemoryStorage implements Storage {

    const CREATED_AT = 'created_at';
    const UPDATED_AT = 'updated_at';
    const EXPIRATION = 'expiration';

    private $data = [];

    protected function initialData( int $creationTime, int $updateTime, int $expirationTime = -1 ): array {
        return [
            self::CREATED_AT => $creationTime,
            self::UPDATED_AT => $updateTime,
            self::EXPIRATION => $expirationTime
        ];
    }

    public function createSession( string $sessionId, ?int $creationTime = null, ?int $expirationTime = null ): Storage {

        $creationTime = $creationTime ?? time();
        $expirationTime = $expirationTime ?? NEVER_EXPIRES;

        $this->data[ $sessionId ] = $this->initialData(
            $creationTime, $creationTime, $expirationTime );

        return $this;
    }

    public function removeSession( string $sessionId ): bool {
        $exists = $this->hasSession( $sessionId );
        if ( $exists ) {
            unset( $this->data[ $sessionId ] );
        }
        return $exists;
    }

    public function hasSession( string $sessionId ): bool {
        return array_key_exists( $sessionId, $this->data );
    }

    public function sessionCount(): int {
        return count( $this->data );
    }


    public function removeAllSessions(): int {
        $count = $this->sessionCount();
        $this->data = [];
        return $count;
    }


    private function &ensureSession( string $sessionId ): array {
        if ( ! array_key_exists( $sessionId, $this->data ) ) {
            $this->createSession( $sessionId, time() );
        }
        return $this->data[ $sessionId ];
    }

    public function setItem( string $sessionId, string $key, mixed $value ): Storage {
        $sessionData = &$this->ensureSession( $sessionId );
        $sessionData[ $key ] = $value;
        return $this;
    }

    public function getItem( string $sessionId, string $key ): mixed {
        $sessionData = &$this->ensureSession( $sessionId );
        return $sessionData[ $key ] ?? null;
    }

    public function removeItem( string $sessionId, string $key ): bool {
        $sessionData = &$this->ensureSession( $sessionId );
        $exists = array_key_exists( $key, $sessionData );
        if ( $exists ) {
            unset( $sessionData[ $key ] );
        }
        return $exists;
    }

    public function setItems( string $sessionId, array $map ): Storage {
        $sessionData = &$this->ensureSession( $sessionId );
        $sessionData = $map;
        return $this;
    }

    public function getItems( string $sessionId ): array {
        return $this->ensureSession( $sessionId );
    }

    public function clearItems( string $sessionId ): bool {
        $exist = $this->hasSession( $sessionId );
        if ( $exist ) {
            $creationTime = $this->getCreationTime( $sessionId );
            $expirationTime = $this->getExpirationTime( $sessionId );
            $this->data[ $sessionId ] = $this->initialData( $creationTime, time(), $expirationTime );
        }
        return $exist;
    }

    public function copyItems( string $fromSessionId, string $toSessionId ): bool {

        // Returns false if one of the session ids are not found
        if ( ! isset( $this->data[ $fromSessionId ], $this->data[ $toSessionId ] ) ) {
            return false;
        }

        $fromData = $this->data[ $fromSessionId ];
        $ignoreList = [ self::CREATED_AT, self::UPDATED_AT, self::EXPIRATION ];
        foreach ( $fromData as $key => $value ) {
            // Ignores the keys in the list
            if ( array_search( $key, $ignoreList, true ) !== false ) {
                continue;
            }
            $this->data[ $toSessionId ][ $key ] = $this->data[ $fromSessionId ][ $key ];
        }
        return true;
    }

    public function getUpdateTime( string $sessionId ): int {
        return $this->data[ $sessionId ][ self::UPDATED_AT ] ?? 0;
    }

    public function getCreationTime( string $sessionId ): int {
        return $this->data[ $sessionId ][ self::CREATED_AT ] ?? 0;
    }

    public function getExpirationTime( string $sessionId ): int {
        return $this->data[ $sessionId ][ self::EXPIRATION ] ?? NEVER_EXPIRES;
    }

    public function isExpired( string $sessionId, ?int $currentTime = null ): bool {
        $expirationTime = $this->getExpirationTime( $sessionId );
        if ( $expirationTime === NEVER_EXPIRES ) {
            return false;
        }
        if ( $currentTime === null ) {
            $currentTime = time();
        }
        return $currentTime >= $expirationTime;
    }

    public function postponeExpirationTime( string $sessionId, int $seconds ): bool {
        $sessionData = &$this->ensureSession( $sessionId );
        $sessionData[ self::EXPIRATION ] += $seconds;
        return true;
    }

    public function removeAllExpiredSessions( ?int $currentTime = null ): int {
        $count = 0;
        foreach ( $this->data as $sessionId => $sessionData ) {
            if ( $this->isExpired( $sessionId, $currentTime ) ) {
                unset( $this->data[ $sessionId ] );
                $count++;
            }
        }
        return $count;
    }
}
