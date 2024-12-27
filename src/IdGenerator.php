<?php
namespace phputil\session;

interface IdGenerator {

    /**
     * Returns a new session id.
     *
     * @return string
     */
    public function generate(): string;

}