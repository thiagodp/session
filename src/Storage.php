<?php
namespace phputil\session;

const NEVER_EXPIRES = PHP_INT_MAX;

interface Storage {

    //
    // Session
    //

    public function createSession( string $sid, ?int $creationTime = null, ?int $expirationTime = null ): Storage;

    public function removeSession( string $sid ): bool;

    public function hasSession( string $sid ): bool;

    public function sessionCount(): int;

    public function removeAllSessions(): int;

    //
    // Items
    //

    public function setItem( string $sid, string $key, mixed $value ): Storage;

    public function getItem( string $sid, string $key ): mixed;

    public function removeItem( string $sid, string $key ): bool;

    public function setItems( string $sid, array $map ): Storage;

    public function getItems( string $sid ): array;

    public function clearItems( string $sid ): bool;

    public function copyItems( string $fromSID, string $toSID ): bool;

    //
    // Metadata
    //

    public function getUpdateTime( string $sid ): int;

    public function getCreationTime( string $sid ): int;

    public function getExpirationTime( string $sid ): int;

    //
    // Expiration
    //

    public function isExpired( string $sid, ?int $currentTime = null ): bool;

    public function postponeExpirationTime( string $sid, int $seconds ): bool;

    public function removeAllExpiredSessions( ?int $currentTime = null ): int;
}
