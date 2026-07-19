<?php
declare(strict_types=1);

namespace phputil\session;

use \Override;

/**
 * Fake session id handler. Useful for testing purposes.
 *
 * @author Thiago Delgado Pinto
 */
class FakeSessionIdTransport implements SessionIdTransport {

    public function __construct(
        public string|null $sessionId = null,
        public bool $writeSuccessful = true,
        public bool $deleteSuccessful = true,
    ) {
    }

    #[Override]
    public function read(): string|null { return $this->sessionId; }

    #[Override]
    public function write( string $sessionId, int $expiration, array $options = [] ): void {
        if ( ! $this->writeSuccessful ) {
            throw new SessionTransportException( 'Could not write.' );
        }
    }

    #[Override]
    public function delete( string $sessionId, array $options = [] ): void {
        if ( ! $this->deleteSuccessful ) {
            throw new SessionTransportException( 'Could not delete.' );
        }
    }

}