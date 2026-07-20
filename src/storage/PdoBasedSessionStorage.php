<?php
declare(strict_types=1);

namespace phputil\session;

use Closure;
use Override;
use DateTime;
use PDO;
use PDOException;

use function serialize;
use function unserialize;
use function call_user_func;

/**
 * PDO-based session storage.
 *
 * By default, the session data array is serialized/deserialized using PHP's `serialize`/`unserialize` functions.
 * If you need, you can change that behavior by defining your own session-to-record and record-to-session converters.
 *
 * If you also create a child class and overwrite SQL methods - `getSelectSql()`, `getUpdateSql()`, and `getInsertSql()` to fit your needs.
 * For instance, if you need to have `user_id` as a table field - instead of having it serialized as session data - you can change these methods,
 * together with the record converters.
 *
 * @author Thiago Delgado Pinto
 */
class PdoBasedSessionStorage implements SessionStorage {

    /**
     * Constructor
     *
     * @param PDO $pdo Connection to a database.
     * @param SessionSchema $schema Table schema.
     * @param ?Closure $sessionDataToRecordConverter Function to convert session data to a record.
     * @param ?Closure $recordToSessionDataConverter Function to convert a record to session data.
     */
    public function __construct(
        protected readonly PDO $pdo,
        protected readonly SessionSchema $schema = new SessionSchema(),
        private readonly ?Closure $sessionDataToRecordConverter = null,
        private readonly ?Closure $recordToSessionDataConverter = null,
    ) {
    }


    /**
     * Converts a record into a SessionData object.
     * @param array{active: int, creation: int, data: string, expiration: int, update: int} $r
     * @return \phputil\session\SessionData
     */
    protected function recordToSessionData( array $r ): SessionData {

        /** @var array<string,mixed> */
        $data = (array) @unserialize( $r[ 'data' ] );

        return new SessionData(
            $data,
            $r[ 'expiration' ],
            $r[ 'active' ] == 1,
            $r[ 'creation' ],
            $r[ 'update' ],
        );
    }


    /**
     * Converts a SessionData into a record.
     * @param \phputil\session\SessionData $s
     * @return array{active: int, creation: int, data: string, expiration: int, update: int}
     */
    protected function sessionDataToRecord( SessionData $s ): array {
        return [
            'data' => @serialize( $s->data ),
            'active' => $s->active ? 1 : 0,
            'expiration' => $s->expiration,
            'creation' => $s->creation,
            'update' => $s->update,
        ];
    }


    protected function getSelectSql( SessionSchema $s ): string {
        return <<<SQL
            SELECT
                `{$s->data}` AS `data`,
                `{$s->active}` AS `active`,
                `{$s->expiration}` AS `expiration`,
                `{$s->creation}` AS `creation`,
                `{$s->update}` AS `update`
            FROM `{$s->tableName}`
            WHERE `{$s->sid}` = ?
        SQL;
    }


    protected function getUpdateSql( SessionSchema $s ): string {
        return <<<SQL
            UPDATE `{$s->tableName}` SET
                `{$s->data}` = :data,
                `{$s->active}` = :active,
                `{$s->expiration}` = :expiration,
                `{$s->creation}` = :creation,
                `{$s->update}` = :update
            WHERE `{$s->sid}` = :sid
        SQL;
    }


    protected function getInsertSql( SessionSchema $s ): string {
        return <<<SQL
            INSERT INTO `{$s->tableName}`
                ( `{$s->sid}`, `{$s->data}`, `{$s->active}`, `{$s->expiration}`, `{$s->creation}`, `{$s->update}` )
            VALUES
                ( :sid, :data, :active, :expiration, :creation, :update )
        SQL;
    }

    //
    // SessionStorage
    //

    #[Override]
    public function read( string $sessionId ): SessionData|null {
        try {
            $sql = $this->getSelectSql( $this->schema );
            $ps = $this->pdo->prepare( $sql );
            $ps->setFetchMode( PDO::FETCH_ASSOC );
            $ps->execute( [ $sessionId ] );

            /** @var array{active: int, creation: int, data: string, expiration: int, update: int}|false */
            $r = $ps->fetch();

            if ( $r === false ) {
                return null;
            }

            if ( $this->recordToSessionDataConverter === null ) {
                return $this->recordToSessionData( $r );
            }

            $obj = call_user_func( $this->recordToSessionDataConverter, $r );
            if ( $obj instanceof SessionData ) {
                return $obj;
            }
            throw new SessionException( 'The record should be converted to a session data object.' );

        } catch ( PDOException $e ) {
            throw new SessionStorageException( 'Error reading the session.', 0, $e );
        }
    }


    #[Override]
    public function write( string $sessionId, SessionData $data ): void {

        $inserting = false;
        try {
            $params = [];
            if ( $this->sessionDataToRecordConverter === null ) {
                $params = $this->sessionDataToRecord( $data );
            } else {
                $params = (array) call_user_func( $this->sessionDataToRecordConverter, $data );
            }
            $params[ 'sid' ] = $sessionId;

            $sqlUpdate = $this->getUpdateSql( $this->schema );
            $ps = $this->pdo->prepare( $sqlUpdate );
            $ps->execute( $params );

            if ( $ps->rowCount() < 1 ) {
                $inserting = true;
                // Try to insert
                $sqlInsert = $this->getInsertSql( $this->schema );
                $ps = $this->pdo->prepare( $sqlInsert );
                $ps->execute( $params );
            }

        } catch ( PDOException $e ) {
            $msg = $inserting ? 'Error inserting the session' : 'Error updating the session';
            throw new SessionStorageException( $msg, 0, $e );
        }
    }


    #[Override]
    public function delete( string $sessionId ): bool {
        $s = $this->schema;
        try {
            $sql = "DELETE FROM `{$s->tableName}` WHERE `{$s->sid}` = ?";
            $ps = $this->pdo->prepare( $sql );
            $ps->execute( [ $sessionId ] );

            return $ps->rowCount() > 0;

        } catch ( PDOException $e ) {
            throw new SessionStorageException( 'Error deleting the session', 0, $e );
        }
    }


    #[Override]
    public function deleteAllExpired( int $now = ALIAS_TO_NOW ): int {
        fixAliasToNow( $now );

        $s = $this->schema;
        try {
            $sql = "DELETE FROM `{$s->tableName}` WHERE `{$s->expiration}` < ?";
            $ps = $this->pdo->prepare( $sql );
            $ps->execute( [ $now ] );

            return $ps->rowCount();

        } catch ( PDOException $e ) {
            throw new SessionStorageException( 'Error deleting the expired sessions', 0, $e );
        }
    }


    #[Override]
    public function inactivateAllExpired( int $now = ALIAS_TO_NOW ): int {
        fixAliasToNow( $now );

        $s = $this->schema;
        try {
            $sql = "UPDATE `{$s->tableName}` SET `{$s->active}` = 0 WHERE `{$s->expiration}` < ?";
            $ps = $this->pdo->prepare( $sql );
            $ps->execute( [ $now ] );

            return $ps->rowCount();

        } catch ( PDOException $e ) {
            throw new SessionStorageException( 'Error deleting the expired sessions', 0, $e );
        }
    }

}