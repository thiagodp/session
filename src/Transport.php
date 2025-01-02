<?php
namespace phputil\session;

interface Transport {

    /**
     * Returns the Session ID or `null` if not found.
     *
     * @return string|null
     */
    public function getSessionId(): ?string;

    public function setSessionId( string $sid ): void;

}
