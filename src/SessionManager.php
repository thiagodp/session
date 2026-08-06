<?php
declare(strict_types=1);

namespace phputil\session;

/**
 * Session manager
 *
 * @author Thiago Delgado Pinto
 */
class SessionManager {

    public function __construct(
        protected readonly Storage $storage,
        protected readonly IdTransporter $idTransporter = new CookieBasedIdTransporter(),
        protected readonly IdGenerator $idGenerator = new SecureIdGenerator(),
        protected readonly Clock $clock = new SystemClock(),
    ) {
    }

    /**
     * Gets the current session or `null` if not found. Optionally, it can also clean expired sessions.
     *
     * @param \phputil\session\Cleaning $cleaningForExpiredSessions Option to clean expired sessions. No cleaning by default.
     * @return \phputil\session\Session|null
     */
    public function getCurrent( Cleaning $cleaningForExpiredSessions = Cleaning::NONE ): ?Session {

        switch ( $cleaningForExpiredSessions ) {
            case Cleaning::DELETE: $this->storage->deleteAllExpired( $this->clock->now() ); break;
            case Cleaning::INACTIVATE: $this->storage->inactivateAllExpired( $this->clock->now() ); break;
        }

        $sid = $this->idTransporter->get();
        if ( $sid === null ) { // e.g. No cookie
            return null;
        }

        return $this->storage->read( $sid ); // It can be null
    }


    /**
     * Creates a new, unsaved, unpublished session.
     *
     * @param int $secondsToExpire
     * @return \phputil\session\Session
     */
    public function create( int $secondsToExpire = 0 ): Session {
        $sid = $this->idGenerator->generate();
        $now = $this->clock->now();
        $expiration = $now + $secondsToExpire;
        return new Session( $sid, [], true, $expiration, $now, $now );
    }


    /**
     * Saves the given session and publishes it if needed. Returns the updated session.
     *
     * That is:
     *  - touches it (modifies its `update` value);
     *  - updates it in the storage;
     *  - publishes it if needed.
     *
     * Notes:
     *  - The session is published if: it is active, not expired, and if it needs publishing.
     *
     * @param \phputil\session\Session $session
     * @param array<string,mixed> $publishingOptions
     * @return \phputil\session\Session Session with `update` value changed.
     *
     * @throws \phputil\session\StorageException
     * @throws \phputil\session\IdTransportException
     */
    public function save( Session $session, array $publishingOptions = [] ): Session {

        $now = $this->clock->now();

        $session = $session->touch( $now ); // Updates the 'update' attribute

        $this->storage->write( $session );

        $sid = $this->idTransporter->get();

        if ( $session->isGood( $now ) &&
            ( $sid === null || $this->idTransporter->needsPublishingOnEverySessionDataUpdate() )
        ) {
            $this->idTransporter->publish( $session->sid, $session->expiration, $publishingOptions );
        }

        return $session;
    }


    /**
     * Postpones the session expiration. It returns the updated session.
     *
     * That is:
     *  - touches it;
     *  - updates its `expiration` and `update` values in the storage;
     *  - publishes it, with the new expiration.
     *
     * Note:
     *  - A inactive session cannot be postponed.

     * @param \phputil\session\Session $session
     * @param int $secondsToAdd
     * @param array<string,mixed> $publishingOptions
     * @return \phputil\session\Session
     *
     * @throws \phputil\session\SessionException If the session is inactive
     * @throws \phputil\session\StorageException
     * @throws \phputil\session\IdTransportException
     */
    public function postpone( Session $session, int $secondsToAdd, array $publishingOptions = [] ): Session {

        if ( ! $session->active ) {
            throw new SessionException( 'An inactive session cannot be postponed.' );
        }

        $now = $this->clock->now();

        $session = $session->postpone( $secondsToAdd )->touch( $now );

        $this->storage->updateForPostponing( $session );

        $this->idTransporter->publish( $session->sid, $session->expiration, $publishingOptions );

        return $session;
    }


    /**
     * Regenerates the session id. It returns the updated session.
     *
     * That is:
     *  - updates the id in the storage;
     *  - invalidates the old session id;
     *  - reads the new session from the storage using the new id;
     *  - publishes the new id.
     *
     * Note:
     *  - Session's `update` value is not touched.
     *
     * @param string $oldSessionId Old session id.
     * @param array<string,mixed> $invalidationOptions Options for the `IdTransporter` to invalidate the old session id. Optional.
     * @param array<string,mixed> $publishingOptions Options for the `IdTransporter` to publish the new session id. Optional.
     * @return \phputil\session\Session
     *
     * @throws \phputil\session\StorageException
     * @throws \phputil\session\IdTransportException
     */
    public function regenerateId( string $oldSessionId, array $invalidationOptions = [], array $publishingOptions = [] ): ?Session {

        $newSessionId = $this->idGenerator->generate();

        $oldSessionFound = $this->storage->updateSessionId( $oldSessionId, $newSessionId );

        if ( ! $oldSessionFound ) {
            return null;
        }

        // Invalidate the old session id
        $this->idTransporter->invalidate( $oldSessionId, $invalidationOptions );

        $session = $this->storage->read( $newSessionId );
        if ( $session === null ) {
            return null;
        }

        // Publish the new session id
        $this->idTransporter->publish( $newSessionId, $session->expiration, $publishingOptions );

        return $session;
    }


    /**
     * Destroys the session.
     *
     * That is:
     * - Invalidates the session cookie.
     * - Deletes the session from the storage.
     *
     * Returns `true` if it was found in the storage, `false` otherwise.
     *
     * @param \phputil\session\Session $session Session to clear.
     * @param array<string,mixed> $sessionInvalidationOptions Session invalidation options, for expiring the cookie.
     * @return bool
     *
     * @throws \phputil\session\IdTransportException
     * @throws \phputil\session\StorageException
     */
    public function destroy( Session $session, array $sessionInvalidationOptions = [] ): bool {
        $this->idTransporter->invalidate( $session->sid, $sessionInvalidationOptions );
        return $this->storage->delete( $session->sid );
    }


    /**
     * Inactivates the session.
     *
     * That is:
     * - Invalidates the session cookie.
     * - Saves the session in the storage with "active" set to false.
     *
     * Returns the updated session.
     *
     * @param \phputil\session\Session $session Session to clear.
     * @param array<string,mixed> $sessionInvalidationOptions Session invalidation options, for expiring the cookie.
     * @return \phputil\session\Session
     *
     * @throws \phputil\session\IdTransportException
     * @throws \phputil\session\StorageException
     */
    public function inactivate( Session $session, array $sessionInvalidationOptions = [] ): Session {

        $this->idTransporter->invalidate( $session->sid, $sessionInvalidationOptions );

        $inactiveSession = $session->inactivate()->touch( $this->clock->now() );
        $this->storage->write( $inactiveSession );

        return $inactiveSession;
    }


    /**
     * Deletes all expired sessions.
     *
     * @return int Number of deleted sessions.
     *
     * @throws \phputil\session\StorageException
     */
    public function deleteExpired(): int {
        return $this->storage->deleteAllExpired( $this->clock->now() );
    }


    /**
     * Inactivate all expired sessions.
     *
     * @return int Number of inactivated sessions.
     *
     * @throws \phputil\session\StorageException
     */
    public function inactivateExpired(): int {
        return $this->storage->inactivateAllExpired( $this->clock->now() );
    }

}