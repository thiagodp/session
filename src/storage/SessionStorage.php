<?php
declare(strict_types=1);

namespace phputil\session;

/**
 * Session storage.
 *
 * @author Thiago Delgado Pinto
 */
interface SessionStorage {

    /**
     * Returns the session data with the given session id, or `null` if not found.
     *
     * @param string $sessionId
     * @return \phputil\session\SessionData|null
     *
     * @throws \phputil\session\SessionStorageException In case of a storage problem.
     */
    public function read( string $sessionId ): SessionData|null;

    /**
     * Writes a session data.
     *
     * @param string $sessionId Session id
     * @param \phputil\session\SessionData $data           Session data
     *
     * @throws \phputil\session\SessionStorageException In case of a storage problem.
     */
    public function write( string $sessionId, SessionData $data ): void;

    /**
     * Deletes a session data by the given session id.
     *
     * @param string $sessionId Session id
     * @return bool If the session was found to delete the data.
     *
     * @throws \phputil\session\SessionStorageException In case of a storage problem.
     */
    public function delete( string $sessionId ): bool;

    /**
     * Deletes all the sessions that are expired.
     *
     * @param int $now Current time, to compute the expiration. Optional.
     * @return int  The number of deleted sessions.
     *
     * @throws \phputil\session\SessionStorageException In case of a storage problem.
     */
    public function deleteAllExpired( int $now = ALIAS_TO_NOW ): int;

    /**
     * Inactivate all the sessions that are expired.
     *
     * @param  int $now Current time, to compute the expiration. Optional.
     * @return int  The number of inactivated sessions.
     *
     * @throws \phputil\session\SessionStorageException In case of a storage problem.
     */
    public function inactivateAllExpired( int $now = ALIAS_TO_NOW ): int;

}
