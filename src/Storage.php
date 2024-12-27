<?php
namespace phputil\session;

interface Storage {

    /**
     * Retrieves a session content from the given id.
     *
     * @param string $sessionId Session id.
     * @return \phputil\session\SessionContent|null
     *
     * @throws \phputil\session\StorageException
     */
    public function load( string $sessionId ): ?SessionContent;

    /**
     * Saves a session content.
     *
     * @param \phputil\session\SessionContent $content
     * @return void
     *
     * @throws \phputil\session\StorageException
     */
    public function save( SessionContent $content ): void;

}
