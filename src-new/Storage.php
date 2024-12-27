<?php

/*

==========
session
----------
id
created_at
----------

============
session_data
------------
session_id
key
value
updated_at
------------

*/



interface Storage {

    public function createSession( string $sessionId, int $creationTime ): Storage;

    public function removeSession( string $sessionId ): Storage;

    public function setItem( string $sessionId, string $key, mixed $value ): Storage;

    public function getItem( string $sessionId, string $key ): mixed;

    public function removeItem( string $sessionId, string $key ): bool;

    public function clearItems( string $sessionId ): bool;

    public function copyItems( string $fromSessionId, string $toSessionId ): Storage;

    public function getUpdateTime( string $sessionId ): int;

    public function getCreationTime( string $sessionId ): int;

}