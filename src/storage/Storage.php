<?php
declare(strict_types=1);

namespace phputil\session;

/**
 * Session storage.
 *
 * @author Thiago Delgado Pinto
 */
interface Storage {

    /**
     * Returns the session data with the given session id, or `null` if not found.
     *
     * @param string $sessionId
     * @return \phputil\session\Session|null
     *
     * @throws \phputil\session\StorageException In case of a storage problem.
     */
    public function read( string $sessionId ): Session|null;

    /**
     * Writes a session.
     *
     * @param \phputil\session\Session $s Session data
     *
     * @throws \phputil\session\StorageException In case of a storage problem.
     */
    public function write( Session $s ): void;


    /**
     * Updates the session id.
     *
     * @param string $oldSessionId Old session id.
     * @param string $newSessionId New session id.
     * @return bool `true` if the old session was found, `false` otherwise.
     *
     * @throws \phputil\session\StorageException In case of a storage problem.
     */
    public function updateSessionId( string $oldSessionId, string $newSessionId ): bool;


    /**
     * Updates the given session's `expiration` and `update` values.
     *
     * @param \phputil\session\Session $s
     * @return bool `true` if the session was found, `false` otherwise.
     */
    public function updateForPostponing( Session $s ): bool;

    /**
     * Deletes the session data by the given session id.
     *
     * @param string $sessionId Session id
     * @return bool If the session was found to delete the data.
     *
     * @throws \phputil\session\StorageException In case of a storage problem.
     */
    public function delete( string $sessionId ): bool;

    /**
     * Deletes all the sessions that are expired.
     *
     * @param ?int $now Current time, to compute the expiration. Optional.
     * @return int  The number of deleted sessions.
     *
     * @throws \phputil\session\StorageException In case of a storage problem.
     */
    public function deleteAllExpired( ?int $now = null ): int;

    /**
     * Inactivate all the sessions that are expired.
     *
     * @param  ?int $now Current time, to compute the expiration. Optional.
     * @return int  The number of inactivated sessions.
     *
     * @throws \phputil\session\StorageException In case of a storage problem.
     */
    public function inactivateAllExpired( ?int $now = null ): int;

}
