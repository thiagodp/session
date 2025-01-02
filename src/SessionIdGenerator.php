<?php
namespace phputil\session;

interface SessionIdGenerator {

    /**
     * Returns a new session id.
     *
     * @return string
     */
    public function generate(): string;

}
