<?php
namespace phputil\session;

interface Transport {

    /**
     * Returns the session id or `null` if not found.
     *
     * @return string|null
     */
    public function getSessionId(): ?string;

    public function setSessionId( string $id ): void;

}
