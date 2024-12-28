<?php
namespace phputil\session;

const CREATED_AT = 'created_at';
const UPDATED_AT = 'updated_at';

class InMemoryStorage implements Storage {

    private $data = [];

    protected function initialData( int $creationTime, int $updateTime ): array {
        return [ CREATED_AT => $creationTime, UPDATED_AT => $updateTime ];
    }


    public function createSession( string $sessionId, int $creationTime ): Storage {
        $this->data[ $sessionId ] = $this->initialData( $creationTime, $creationTime );
        return $this;
    }

    public function removeSession( string $sessionId ): Storage {
        unset( $this->data[ $sessionId ] );
        return $this;
    }

    public function existSession( string $sessionId ): bool {
        return array_key_exists( $sessionId, $this->data );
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
        $exist = $this->existSession( $sessionId );
        if ( $exist ) {
            $creationTime = $this->getCreationTime( $sessionId );
            $this->data[ $sessionId ] = $this->initialData( $creationTime, time() );
        }
        return $exist;
    }

    public function copyItems( string $fromSessionId, string $toSessionId ): Storage {
        $this->data[ $toSessionId ] = ( $this->data[ $fromSessionId ] ?? $this->initialData( time(), time() ) );
        return $this;
    }

    public function getUpdateTime( string $sessionId ): int {
        return $this->data[ $sessionId ][ UPDATED_AT ] ?? 0;
    }

    public function getCreationTime( string $sessionId ): int {
        return $this->data[ $sessionId ][ CREATED_AT ] ?? 0;
    }

}