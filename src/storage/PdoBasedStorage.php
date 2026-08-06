<?php
declare(strict_types=1);

namespace phputil\session;

use Closure;
use Override;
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
class PdoBasedStorage implements Storage {

    protected final string $identifierWrapper;

    const BACKTICK_WRAPPER = '`';

    /**
     * Constructor
     *
     * @param PDO $pdo Connection to a database.
     * @param Schema $schema Table schema.
     * @param ?Closure(Session):array{sid: string, data: string, active: int, expiration: int, creation: int, update: int} $sessionToRecordConverter Function to convert a session into a record.
     * @param ?Closure(array{sid: string, data: string, active: int, expiration: int, creation: int, update: int}): Session $recordToSessionConverter Function to convert a record into a session.
     */
    public function __construct(
        protected readonly PDO $pdo,
        protected readonly Schema $schema = new Schema(),
        private readonly ?Closure $sessionToRecordConverter = null,
        private readonly ?Closure $recordToSessionConverter = null,
    ) {
        $this->identifierWrapper = $this->detectIdentifierWrapper();
    }


    /**
     * Returns the database driver name.
     *
     * @return string
     */
	public function driverName(): string {
		return $this->pdo->getAttribute( constant( 'PDO::ATTR_DRIVER_NAME' ) );
	}


    /**
     * Returns the identifier (name) wrapper according to the driver name.
     *
     * For instance, MySQL uses '`' while PostgreSQL uses '"'.
     *
     * @return string
     */
    public function detectIdentifierWrapper(): string {
        return match ( $this->driverName() ) {
            'mysql', 'sqlite' => self::BACKTICK_WRAPPER,
            default => '"'
        };
    }


    /**
     * Changes the SQL wrapper if needed. It assumes that the given SQL uses backtick (`) wrappers.
     *
     * @param string $sql
     * @return string
     */
    public function adaptWrapper( string $sql ): string {

        if ( $this->identifierWrapper != self::BACKTICK_WRAPPER ) {
            return str_replace( self::BACKTICK_WRAPPER, $this->identifierWrapper, $sql );
        }

        return $sql;
    }


    /**
     * Converts a record into a Session object.
     *
     * @param array{sid: string, data: string, active: int, expiration: int, creation: int, update: int} $r
     * @return \phputil\session\Session
     */
    protected function recordToSession( array $r ): Session {

        /** @var array<string,mixed> */
        $data = (array) @unserialize( $r[ 'data' ] );

        return new Session(
            $r[ 'sid' ],
            $data,
            $r[ 'active' ] == 1,
            $r[ 'expiration' ],
            $r[ 'creation' ],
            $r[ 'update' ],
        );
    }


    /**
     * Converts a Session into a record.
     *
     * @param \phputil\session\Session $s
     * @return array{sid: string, data: string, active: int, expiration: int, creation: int, update: int}
     */
    protected function sessionToRecord( Session $s ): array {
        return [
            'sid' => $s->sid,
            'data' => @serialize( $s->data ),
            'active' => $s->active ? 1 : 0,
            'expiration' => $s->expiration,
            'creation' => $s->creation,
            'update' => $s->update,
        ];
    }


    protected function getSelectSql( Schema $sc ): string {
        $sql = <<<SQL
            SELECT
                `{$sc->sid}` AS `sid`,
                `{$sc->data}` AS `data`,
                `{$sc->active}` AS `active`,
                `{$sc->expiration}` AS `expiration`,
                `{$sc->creation}` AS `creation`,
                `{$sc->update}` AS `update`
            FROM `{$sc->tableName}`
            WHERE `{$sc->sid}` = ?
        SQL;

        return $this->adaptWrapper( $sql );
    }


    protected function getUpdateSql( Schema $sc ): string {
        $sql = <<<SQL
            UPDATE `{$sc->tableName}` SET
                `{$sc->data}` = :data,
                `{$sc->active}` = :active,
                `{$sc->expiration}` = :expiration,
                `{$sc->creation}` = :creation,
                `{$sc->update}` = :update
            WHERE `{$sc->sid}` = :sid
        SQL;

        return $this->adaptWrapper( $sql );
    }


    protected function getInsertSql( Schema $sc ): string {
        $sql = <<<SQL
            INSERT INTO `{$sc->tableName}`
                ( `{$sc->sid}`, `{$sc->data}`, `{$sc->active}`, `{$sc->expiration}`, `{$sc->creation}`, `{$sc->update}` )
            VALUES
                ( :sid, :data, :active, :expiration, :creation, :update )
        SQL;

        return $this->adaptWrapper( $sql );
    }

    //
    // SessionStorage
    //

    #[Override]
    public function read( string $sessionId ): Session|null {
        try {
            $sql = $this->getSelectSql( $this->schema );
            $ps = $this->pdo->prepare( $sql );
            $ps->setFetchMode( PDO::FETCH_ASSOC );
            $ps->execute( [ $sessionId ] );

            /** @var array{sid: string, data: string, active: int, expiration: int, creation: int, update: int}|false */
            $r = $ps->fetch();

            if ( $r === false ) {
                return null;
            }

            if ( $this->recordToSessionConverter === null ) {
                return $this->recordToSession( $r );
            }

            $session = call_user_func( $this->recordToSessionConverter, $r );

            if ( ! is_array( $session->data ) ) {
                throw new StorageException( 'The defined record-to-session converter did not convert the record string into an array' );
            }
            return $session;

        } catch ( PDOException $e ) {
            throw new StorageException( 'Error reading the session.', 0, $e );
        }
    }


    #[Override]
    public function write( Session $session ): void {

        $inserting = false;
        try {
            $params = [];
            if ( $this->sessionToRecordConverter === null ) {
                $params = $this->sessionToRecord( $session );
            } else {
                $params = call_user_func( $this->sessionToRecordConverter, $session );

                if ( ! is_array( $params ) ) {
                    throw new StorageException( 'The defined session-to-record converter did not return an array' );
                }

                if ( ! is_string( $params['data'] ) ) {
                    throw new StorageException( 'The defined session-to-record converter must transform (serialize) "data" into a string value' );
                }
            }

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
            throw new StorageException( $msg, 0, $e );
        }
    }


    #[Override]
    public function updateSessionId( string $oldSessionId, string $newSessionId ): bool {

        $sc = $this->schema;
        $sql = "UPDATE `{$sc->tableName}` SET `{$sc->sid}` = :newSID WHERE `{$sc->sid}` = :oldSID";
        $sql = $this->adaptWrapper( $sql );

        try {
            $ps = $this->pdo->prepare( $sql );

            $ps->execute( [
                'newSID' => $newSessionId,
                'oldSID' => $oldSessionId,
            ] );

            return $ps->rowCount() > 0;
        } catch ( PDOException $e ) {
            throw new StorageException( 'Error updating the session id', 0, $e );
        }
    }


    #[Override]
    public function updateForPostponing( Session $s ): bool {

        $sc = $this->schema;
        $sql = "UPDATE `{$sc->tableName}` SET `{$sc->expiration}` = :expiration, `{$sc->update}` = :update WHERE `{$sc->sid}` = :sid";
        $sql = $this->adaptWrapper( $sql );

        try {
            $ps = $this->pdo->prepare( $sql );

            $ps->execute( [
                'expiration' => $s->expiration,
                'update' => $s->update,
                'sid' => $s->sid,
            ] );

            return $ps->rowCount() > 0;
        } catch ( PDOException $e ) {
            throw new StorageException( 'Error updating the session for postponing', 0, $e );
        }
    }


    #[Override]
    public function delete( string $sessionId ): bool {

        $sc = $this->schema;
        $sql = "DELETE FROM `{$sc->tableName}` WHERE `{$sc->sid}` = ?";
        $sql = $this->adaptWrapper( $sql );

        try {
            $ps = $this->pdo->prepare( $sql );
            $ps->execute( [ $sessionId ] );
            return $ps->rowCount() > 0;
        } catch ( PDOException $e ) {
            throw new StorageException( 'Error deleting the session', 0, $e );
        }
    }


    #[Override]
    public function deleteAllExpired( ?int $now = null ): int {

        $now ??= \time();

        $sc = $this->schema;
        $sql = "DELETE FROM `{$sc->tableName}` WHERE `{$sc->expiration}` <= ?";
        $sql = $this->adaptWrapper( $sql );

        try {
            $ps = $this->pdo->prepare( $sql );
            $ps->execute( [ $now ] );
            return $ps->rowCount();
        } catch ( PDOException $e ) {
            throw new StorageException( 'Error deleting the expired sessions', 0, $e );
        }
    }


    #[Override]
    public function inactivateAllExpired( ?int $now = null ): int {

        $now ??= \time();

        $sc = $this->schema;
        $sql = "UPDATE `{$sc->tableName}` SET `{$sc->active}` = 0 WHERE `{$sc->expiration}` <= ?";
        $sql = $this->adaptWrapper( $sql );

        try {
            $ps = $this->pdo->prepare( $sql );
            $ps->execute( [ $now ] );
            return $ps->rowCount();
        } catch ( PDOException $e ) {
            throw new StorageException( 'Error inactivating the expired sessions', 0, $e );
        }
    }

}