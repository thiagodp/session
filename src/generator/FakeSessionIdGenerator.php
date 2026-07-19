<?php
declare(strict_types=1);

namespace phputil\session;

/**
 * Fake session id generator. Useful for testing purposes.
 *
 * @author Thiago Delgado Pinto
 */
class FakeSessionIdGenerator implements SessionIdGenerator {

    public function __construct( public string $sessionId = '' ) {}

    public function generate(): string {
        return $this->sessionId;
    }

}