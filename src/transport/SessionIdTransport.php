<?php
declare(strict_types=1);

namespace phputil\session;

interface SessionIdTransport {

    /**
     * Reads the session id.
     *
     * @return string|null
     *
     * @throws \phputil\session\SessionTransportException In case of read error.
     */
    public function read(): string|null;

    /**
     * Writes a session id.
     *
     * @param string $sessionId             Session id.
     * @param int $expiration               Session id expiration.
     * @param array<string,mixed> $options  Write options. Optional.
     *
     * @throws \phputil\session\SessionTransportException In case of a write error.
     */
    public function write( string $sessionId, int $expiration, array $options = [] ): void;


    /**
     * Deletes a session id.
     *
     * @param string $sessionId             Session Id
     * @param array<string, mixed> $options Deletion options. Optional.
     *
     * @throws \phputil\session\SessionTransportException In case of a delete error.
     */
    public function delete( string $sessionId, array $options = [] ): void;

}
