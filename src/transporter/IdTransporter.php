<?php
declare(strict_types=1);

namespace phputil\session;

/**
 * Session id transporter
 *
 * @author Thiago Delgado Pinto
 */
interface IdTransporter {

    /**
     * Indicates if the transporter needs to publish the session id on every data update.
     *
     * @return bool
     */
    public function needsPublishingOnEverySessionDataUpdate(): bool;

    /**
     * Gets the session id or null if not found.
     * @return string|null
     */
    public function get(): ?string;

    /**
     * Publish the session id.
     *
     * @param string $sessionId Session id to publish.
     * @param int|null $expiration Expiration timestamp. If `null` it assumes the transporter's default expiration value.
     * @param array<string,mixed> $options Publishing options.
     * @return void
     */
    public function publish( string $sessionId, ?int $expiration = null, array $options = [] ): void;

    /**
     * Invalidates the given session id.
     *
     * @param string $sessionId Session id to invalidate.
     * @param array<string,mixed> $options Invalidation options.
     * @return void
     */
    public function invalidate( string $sessionId, array $options = [] ): void;
}
