<?php
namespace phputil\session;

class Session {

    private ?string $currentId = null;
    private IdGenerator $idGenerator;

    public function __construct(
        private Transport $transport,
        private Storage $storage,
        ?IdGenerator $idGenerator = null
    ) {
        if ( $idGenerator === null ) {
            $this->idGenerator = new DefaultIdGenerator();
        } else {
            $this->idGenerator = $idGenerator;
        }
    }

    public function getIdGenerator(): IdGenerator {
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

    public function create(): Session {
        $this->currentId = $this->getIdGenerator()->generate();
        $this->getStorage()->createSession( $this->currentId, time() );
        return $this;
    }

    public function remove(): Session {
        $this->storageForSession()->removeSession( $this->currentId );
        return $this;
    }

    public function setItem( string $key, mixed $value ): Session {
        $this->storageForSession()->setItem(
            $this->currentId, $key, $value );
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

    public function copyItems( string $fromSessionId ): Session {
        $this->storageForSession()->copyItems( $fromSessionId, $this->currentId );
        return $this;
    }

    public function getUpdateTime(): int {
        return $this->storageForSession()->getUpdateTime( $this->currentId );
    }

    public function getCreationTime(): int {
        return $this->storageForSession()->getCreationTime( $this->currentId );
    }

}

?>