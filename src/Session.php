<?php
declare(strict_types=1);

namespace phputil\session;

/**
 * Session
 *
 * @author Thiago Delgado Pinto
 */
class Session {

    private ?SessionData $data = null;
    private ?string $id = null;

    public function __construct(
        private readonly SessionIdTransport $idTransport,
        private readonly SessionStorage $storage,
        private readonly SessionIdGenerator $idGenerator,
        private readonly ActionForExpiredSessions $actionForExpiredSessions = ActionForExpiredSessions::DELETE_ALL,
        private readonly int $defaultExpirationSeconds = 86400, // one day (60 * 60 * 24)
    ) {
    }

    /**
     * Starts the session.
     *
     * @param \phputil\session\SessionData|null $sessionDataIfNew  Session data in case a new session is created. Optional.
     * @param bool $forceNewSessionId                              Flag to force the creation of a new session. Optional.
     * @param array<string,mixed> $idWriteOptions                  Write options for the session id handler. Optional.
     * @return \phputil\session\SessionData                        The session data.
     *
     * @throws \phputil\session\SessionStorageException  In case of a storage problem.
     */
    public function start(
        ?SessionData $sessionDataIfNew = null,
        bool $forceNewSessionId = false,
        array $idWriteOptions = [],
        int $now = ALIAS_TO_NOW,
    ): SessionData {

        fixAliasToNow( $now );

        switch ( $this->actionForExpiredSessions ) {
            case ActionForExpiredSessions::DELETE_ALL: $this->storage->deleteAllExpired( $now ); break;
            case ActionForExpiredSessions::INACTIVATE_ALL: $this->storage->inactivateAllExpired( $now ); break;
        }

        $this->id = $this->idTransport->read();

        if ( ! $forceNewSessionId && $this->id !== null ) { // Session Id sent
            $this->data = $this->storage->read( $this->id ); // Get fresh data
        }

        // No session id sent OR no data stored for the sent id
        if ( $forceNewSessionId || $this->id === null || $this->data === null ) {

            $expiration = $now;
            if ( $this->defaultExpirationSeconds < 0 ) { // It wants to create an expired session?
                $expiration -= 1; // sec
            } else {
                $expiration += $this->defaultExpirationSeconds; // Add the expiration seconds
            }

            if ( $sessionDataIfNew !== null ) {
                $expiration = $sessionDataIfNew->expiration;
            }

            $this->id = $this->idGenerator->generate(); // Generate a new id
            $this->idTransport->write( $this->id, $expiration, $idWriteOptions ); // Publish the new session id

            $this->data = $sessionDataIfNew ?: new SessionData( [], $expiration ); // New data

            $this->storage->write( $this->id, $this->data ); // Write the session

            return $this->data;
        }

        return $this->data;
    }

    public function getId(): ?string {
        return $this->id;
    }

    /**
     * Gets the session data.
     *
     * @return \phputil\session\SessionData|null
     */
    public function getData(): ?SessionData {
        return $this->data;
    }

    /**
     * Updates the session data.
     *
     * @param \phputil\session\SessionData $data Session data.
     *
     * @throws \phputil\session\SessionException         Whether the session is not started.
     * @throws \phputil\session\SessionStorageException  In case of a storage problem.
     */
    public function updateData( SessionData $data ): void {
        $this->checkIfSessionHasId();
        $this->storage->write( $this->id, $data );
        $this->data = $data; // After writing
    }

    /**
     * Postpones the session expiration.
     *
     * @param int $expiration               New expiration timestamp.
     * @param array $idWriteOptions         Write options for the session id handler. Optional. Empty by default.
     * @param int $update                   New value for `SessionData`'s `update`. Optional. It defaults to the current timestamp.
     *
     * @throws \phputil\session\SessionException             If the session it not started.
     * @throws \phputil\session\SessionStorageException      In case of a storage problem.
     * @throws \phputil\session\SessionTransportException    If it could not postpone the expiration in the session id handler.
     */
    public function postponeExpirationTo( int $expiration, array $idWriteOptions = [], int $update = ALIAS_TO_NOW ): void {

        fixAliasToNow( $update );

        $this->checkIfSessionHasId();
        $this->checkIfSessionHasData();

        $this->data->expiration = $expiration;
        $this->data->update = $update;

        $this->updateData( $this->data );
        $this->idTransport->write( $this->id, $expiration, $idWriteOptions );
    }

    /**
     * Destroys the session.
     *
     * @param array $idDeleteOptions Deletion options for the session id handler.
     *
     * @throws \phputil\session\SessionException             If the session it not started.
     * @throws \phputil\session\SessionStorageException      In case of a storage problem.
     * @throws \phputil\session\SessionTransportException    If it could not destroy the session id with its handler.
     */
    public function destroy( array $idDeleteOptions = [] ): void {
        $this->checkIfSessionHasId();

        $this->storage->delete( $this->id );
        $this->idTransport->delete( $this->id, $idDeleteOptions );

        $this->id = null;
        $this->data = null;
    }

    /**
     * Regenerates the session id.
     *
     * It destroys the old session id and make a new one, preserving the data as is.
     *
     * @param array $idDeleteOptions    Id deletion options. Optional.
     * @param array $idWriteOptions     Id write options. Optional.
     * @return \phputil\session\SessionData
     *
     * @throws \phputil\session\SessionException             If the session it not started.
     * @throws \phputil\session\SessionStorageException      In case of a storage problem.
     * @throws \phputil\session\SessionTransportException    If it could not destroy or write the session id.
     */
    public function regenerateId( array $idDeleteOptions = [], array $idWriteOptions = [] ): SessionData {
        $this->checkIfSessionHasData();
        $sessionDataReference = $this->data; // It does not need to clone, since it keeps a reference
        $this->destroy( $idDeleteOptions ); // It makes the current sessionData to become null
        return $this->start( $sessionDataReference, true, $idWriteOptions );
    }

    /**
     * Checks the session id.
     *
     * @throws \phputil\session\SessionException If the session id is null.
     */
    protected function checkIfSessionHasId(): void {
        if ( $this->id === null ) {
            throw new SessionException( 'Session has no id. Please make sure it is started.' );
        }
    }


    /**
     * Checks the session data.
     *
     * @throws \phputil\session\SessionException If the session data is null.
     */
    protected function checkIfSessionHasData(): void {
        if ( $this->data === null ) {
            throw new SessionException( 'Session has no data. Please make sure it is started.' );
        }
    }

}
