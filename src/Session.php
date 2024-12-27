<?php
namespace phputil\session;

class Session {

    private ?SessionContent $content = null;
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

    public function __destruct() {
        $this->save();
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

    protected function ensureContent(): SessionContent {
        if ( $this->content === null ) {
            $this->content = $this->createSessionContent();
        }
        return $this->content;
    }

    public function load( bool $createIfNotFound = false ): ?SessionContent {
        $sessionId = $this->transport->getSessionId();
        if ( $sessionId === null ) {
            $this->content = null;
            if ( $createIfNotFound ) {
                $this->content = $this->createSessionContent();
            }
        } else {
            $this->content = $this->getStorage()->load( $sessionId );
        }
        return $this->content;
    }

    public function create(): SessionContent {
        $this->content = $this->createSessionContent();
        $this->getTransport()->setSessionId( $this->content->id );
        return $this->content;
    }

    public function save(): bool {
        if ( $this->content === null ) {
            return false;
        }

        // Change update time
        $this->content->setUpdate( time() );

        $this->getStorage()->save( $this->content );
        return true;
    }


    public function setItem( string $key, mixed $value ): Session {
        $this->ensureContent()->setItem( $key, $value );
        return $this;
    }

    public function getItem( string $key): mixed {
        return $this->ensureContent()->getItem( $key );
    }

    public function lastUpdate(): int {
        return $this->ensureContent()->update;
    }


    private function createSessionContent(): SessionContent {
        $id = $this->getIdGenerator()->generate();
        return new SessionContent( $id, [], time(), time() );
    }


}

?>