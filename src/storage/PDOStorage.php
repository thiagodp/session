<?php
namespace phputil\session;

use \Exception;
use \PDO;
use \PDOStatement;
use \PDOException;

class PDOStorage implements Storage {

    const CREATED_AT = 'created_at';
    const UPDATED_AT = 'updated_at';
    const EXPIRATION = 'expiration';

    private array $sidToIdMap = []; // cache
    private string $sessionTableName = 'session';
    private string $sessionDataTableName = 'session_data';

    private ?string $sessionSequenceName = null;

    public function __construct(
        private PDO $pdo,
        RelationalStorageSchema $schema
    ) {
        $this->sessionTableName = $schema->sessionTableName();
        $this->sessionDataTableName = $schema->sessionDataTableName();
        $this->sessionSequenceName = $schema->sessionSequenceName();

        $this->ensureStorageSchema( $schema );
    }

    //
    // Utilities
    //

    protected function ensureStorageSchema( RelationalStorageSchema $schema ): void {

        $sessionTableExists = $this->tableExists( $schema->sessionTableExistsSQL() );
        if ( ! $sessionTableExists ) {
            $this->run( $schema->sessionTableCreationSQL() );
        }

        $sessionDataTableExists = $this->tableExists( $schema->sessionDataTableExistsSQL() );
        if ( ! $sessionDataTableExists ) {
            $this->run( $schema->sessionDataTableCreationSQL() );
        }
    }


    protected function tableExists( string $sql ): bool {
        try {
            $ps = $this->run( $sql ); // E.g. 'SELECT 1 FROM session LIMIT 1'
            return $ps->rowCount() > 0;
        } catch ( Exception $e ) {
            return false;
        }
    }


    public function sidToId( string $sid ): ?int {
        if ( isset( $this->sidToIdMap[ $sid ] ) ) {
            return $this->sidToIdMap[ $sid ];
        }

        $cmd = "SELECT id FROM {$this->sessionTableName} WHERE sid = :code";
        $ps = $this->run( $cmd, [ 'code' => $sid ] );
        if ( $ps->rowCount() < 1 ) {
            return null;
        }
        $id = $ps->fetchColumn();
        $this->sidToIdMap[ $sid ] = $id;
        return $id;
    }


    protected function run( string $sql, array $params = [], string $exceptionMessage = '' ): PDOStatement {
        try {
            $ps = $this->pdo->prepare( $sql );
            $ps->execute( $params );
            return $ps;
        } catch ( PDOException $e ) {
            $msg = empty( $exceptionMessage ) ? "Error while executing the SQL command: $sql" : $exceptionMessage;
            throw new StorageException( $msg, intval( $e->getCode() ), $e );
        }
    }

    public function lastInsertId(): int {
        try {
            return intval( $this->pdo->lastInsertId( $this->sessionSequenceName ) );
        } catch ( PDOException $e ) {
            $msg = 'Error retrieving the last insert id.';
            throw new StorageException( $msg, intval( $e->getCode() ), $e );
        }
    }

    protected function retrieveFieldValue( string $sid, string $fieldName ): mixed {
        $cmd = "SELECT {$fieldName} FROM {$this->sessionTableName} WHERE sid = :s";
        $ps = $this->run( $cmd, ['s' => $sid] );
        return $ps->fetchColumn();
    }


    ///////////////////////////////////////////////////////////////////////////
    //
    // Storage
    //
    ///////////////////////////////////////////////////////////////////////////

    //
    // Session
    //

    public function createSession( string $sid, ?int $creationTime = null, ?int $expiration = null ): Storage {

        $creationTime = $creationTime ?? time();
        $expirationTime = $expirationTime ?? NEVER_EXPIRES;

        $cmd = "INSERT INTO {$this->sessionTableName} ( sid, created_at, updated_at, expiration ) VALUES ( :code, :c, :u, :e )";
        $this->run( $cmd, ['code' => $sid, 'c' => $creationTime, 'u' => $creationTime, 'e' => $expiration] );

        $id = $this->lastInsertId();
        $this->sidToIdMap[ $sid ] = $id;

        return $this;
    }


    public function removeSession( string $sid ): bool {
        $cmd = "DELETE FROM {$this->sessionTableName} WHERE sid = :code";
        $ps = $this->run( $cmd, ['code' => $sid] );
        return $ps->rowCount() > 0;
    }


    public function hasSession( string $sid ): bool {
        $cmd = "SELECT id FROM {$this->sessionTableName} WHERE sid = :code";
        $ps = $this->run( $cmd, ['code' => $sid] );
        return $ps->rowCount() > 0;
    }

    public function sessionCount(): int {
        $cmd = "SELECT COUNT( id ) FROM {$this->sessionTableName}";
        $ps = $this->run( $cmd );
        return intval( $ps->fetchColumn() );
    }


    public function removeAllSessions(): int {
        $cmd = "DELETE FROM {$this->sessionTableName}";
        $ps = $this->run( $cmd );
        return $ps->rowCount();
    }

    //
    // Items
    //

    public function setItem( string $sid, string $key, mixed $value ): Storage {
        return $this->setItems( $sid, [ $key => $value ] );
    }

    public function getItem( string $sid, string $key ): mixed {

        $id = $this->sidToId( $sid );
        if ( $id === null ) {
            throw new SessionNotFoundException( 'Session not found: ' . $sid );
        }

        $cmd = "SELECT value FROM {$this->sessionDataTableName} WHERE session_id = :s AND name = :k";
        $ps = $this->run( $cmd, ['s' => $id, 'k' => $key] );
        try {
            if ( $ps->rowCount() < 1 ) {
                return null;
            }
            $ps->setFetchMode( PDO::FETCH_ASSOC );
            return $ps->fetchColumn();
        } catch ( PDOException $e ) {
            throw new StorageException( "Error while getting the item with key \"$key\"." );
        }
    }


    public function removeItem( string $sid, string $key ): bool {

        $id = $this->sidToId( $sid );
        if ( $id === null ) {
            return false;
        }

        $cmd = "DELETE FROM {$this->sessionDataTableName} WHERE session_id = :s AND name = :k";
        $ps = $this->run( $cmd, ['s' => $id, 'k' => $key] );
        return $ps->rowCount() > 0;
    }


    public function setItems( string $sid, array $map ): Storage {

        // Queries the session table for its id, base on the given session id
        $id = $this->sidToId( $sid );
        if ( $id === null ) {
            throw new SessionNotFoundException( 'Session not found: ' . $sid );
        }

        $cmdInsert = "INSERT INTO {$this->sessionDataTableName} ( session_id, name, value ) VALUES ( :s, :k, :v )";
        $cmdUpdate = "UPDATE {$this->sessionDataTableName} SET value = :v WHERE session_id = :s AND name = :k";

        try {
            $needsTransaction = count( $map ) > 0;
            if ( $needsTransaction && ! $this->pdo->inTransaction() ) {
                $this->pdo->beginTransaction();
            }
            foreach ( $map as $key => $value ) {
                $ps = $this->run( $cmdUpdate, ['s' => $id, 'k' => $key, 'v' => $value] );
                if ( $ps->rowCount() > 0 ) {
                    continue; // success
                }
                $this->run( $cmdInsert, ['s' => $id, 'k' => $key, 'v' => $value] );
            }
            if ( $needsTransaction ) {
                $this->pdo->commit();
            }
        } catch ( PDOException $e ) {
            if ( $needsTransaction ) {
                $this->pdo->rollBack();
            }
            throw new StorageException( 'Error while setting an item' );
        }
        return $this;
    }

    public function getItems( string $sid ): array {

        $id = $this->sidToId( $sid );
        if ( $id === null ) {
            throw new SessionNotFoundException( 'Session not found: ' . $sid );
        }

        $cmd = "SELECT name, value FROM {$this->sessionDataTableName} WHERE session_id = :s";
        $ps = $this->run( $cmd, ['s' => $id] );
        $ps->setFetchMode( PDO::FETCH_ASSOC );
        $r = [];
        foreach ( $ps as $row ) {
            $key = $row['name'];
            $r[$key] = $row['value'];
        }
        return $r;
    }


    public function clearItems( string $sid ): bool {
        $id = $this->sidToId( $sid );
        if ( $id === null ) {
            return false;
        }

        $cmd = "DELETE FROM {$this->sessionDataTableName} WHERE session_id = :s";
        $ps = $this->run( $cmd, ['s' => $id] );
        return $ps->rowCount() > 0;
    }


    public function copyItems( string $fromSID, string $toSID ): bool {
        $items = $this->getItems( $fromSID );
        $this->setItems( $toSID, $items );
        return true;
    }

    //
    // Metadata
    //

    public function getUpdateTime( string $sid ): int {
        return intval( $this->retrieveFieldValue( $sid, self::UPDATED_AT ) ?? 0 );
    }

    public function getCreationTime( string $sid ): int {
        return intval( $this->retrieveFieldValue( $sid, self::CREATED_AT ) ?? 0 );
    }

    public function getExpirationTime( string $sid ): int {
        return intval( $this->retrieveFieldValue( $sid, self::EXPIRATION ) ?? NEVER_EXPIRES );
    }

    //
    // Expiration
    //

    public function isExpired( string $sid, ?int $currentTime = null ): bool {
        $expirationTime = $this->getExpirationTime( $sid );
        if ( $expirationTime === NEVER_EXPIRES ) {
            return false;
        }
        if ( $currentTime === null ) {
            $currentTime = time();
        }
        return $currentTime >= $expirationTime;
    }

    public function postponeExpirationTime( string $sid, int $seconds ): bool {
        $cmd = "UPDATE {$this->sessionTableName} SET expiration = expiration + :seconds WHERE sid = :code";
        $ps = $this->run( $cmd, ['seconds' => $seconds, 'code' => $sid] );
        return $ps->rowCount() > 0;
    }

    public function removeAllExpiredSessions( ?int $currentTime = null ): int {
        $cmd = "DELETE FROM {$this->sessionTableName} WHERE expiration <= :time";
        $ps = $this->run( $cmd, [ 'time' => $currentTime ?? time() ] );
        return $ps->rowCount();
    }

}
