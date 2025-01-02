<?php
namespace phputil\session;

class Session {

    private ?string $currentId = null;
    private SessionIdGenerator $idGenerator;

    public function __construct(
        private Transport $transport,
        private Storage $storage,
        ?SessionIdGenerator $idGenerator = null
    ) {
        if ( $idGenerator === null ) {
            $this->idGenerator = new DefaultSessionIdGenerator();
        } else {
            $this->idGenerator = $idGenerator;
        }
    }

    public function getIdGenerator(): SessionIdGenerator {
        return $this->idGenerator;
    }

    public function getTransport(): Transport {
        return $this->transport;
    }

    public function getStorage(): Storage {
        return $this->storage;
    }

    public function getCurrentId(): ?string {
        return $this->currentId;
    }

    protected function ensureSession(): Session {
        if ( $this->currentId === null ) {
            return $this->create();
        }
        return $this;
    }

    protected function storageForSession(): Storage {
        return $this->ensureSession()->getStorage();
    }

    public function load( bool $createIfNotFound = false ): Session {
        $sessionId = $this->getTransport()->getSessionId();
        if ( $sessionId === null ) {
            if ( $createIfNotFound ) {
                return $this->create();
            }
        } else {
            $this->currentId = $sessionId;
        }
        return $this;
    }

    //
    // Storage-like behavior
    //

    public function create( ?int $expirationTime = null ): Session {
        $this->currentId = $this->getIdGenerator()->generate();
        $this->getStorage()->createSession( $this->currentId, time(), $expirationTime );
        return $this;
    }

    public function remove(): Session {
        $this->storageForSession()->removeSession( $this->currentId );
        return $this;
    }

    public function setItem( string $key, mixed $value ): Session {
        $this->storageForSession()->setItem(
            $this->currentId,
            $key,
            $value
        );
        return $this;
    }

    public function getItem( string $key ): mixed {
        return $this->storageForSession()->getItem( $this->currentId, $key );
    }

    public function removeItem( string $key ): bool {
        return $this->storageForSession()->removeItem( $this->currentId, $key );
    }

    public function getItems(): array {
        return $this->storageForSession()->getItems( $this->currentId );
    }

    public function setItems( array $map ): Session {
        $this->storageForSession()->setItems( $this->currentId, $map );
        return $this;
    }

    public function clearItems(): bool {
        return $this->storageForSession()->clearItems( $this->currentId );
    }

    public function copyItems( string $fromSessionId ): bool {
        return $this->storageForSession()->copyItems( $fromSessionId, $this->currentId );
    }

    public function getUpdateTime(): int {
        return $this->storageForSession()->getUpdateTime( $this->currentId );
    }

    public function getCreationTime(): int {
        return $this->storageForSession()->getCreationTime( $this->currentId );
    }

    public function getExpirationTime(): int {
        return $this->storageForSession()->getExpirationTime( $this->currentId );
    }

    public function isExpired( ?int $currentTime = null ): bool {
        return $this->storageForSession()->isExpired( $this->currentId, $currentTime );
    }

    public function postponeExpirationTime( int $seconds ): Session {
        $this->storageForSession()->postponeExpirationTime( $this->currentId, $seconds );
        return $this;
    }

    public function removeAllExpiredSessions( ?int $currentTime = null ): int {
        return $this->storageForSession()->removeAllExpiredSessions( $currentTime );
    }
}

?>