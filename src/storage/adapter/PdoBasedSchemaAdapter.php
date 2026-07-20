<?php
declare(strict_types=1);

namespace phputil\session;

use \PDO;
use \PDOException;

abstract class PdoBasedSchemaAdapter implements SchemaAdapter {

    public function __construct(
        protected readonly PDO $pdo,
        protected readonly ?string $migrationSqlCommand = null,
    ) {
    }

    /**
     * Migration SQL command. Note that commands *must have* `IF NOT EXISTS`.
     *
     * @param \phputil\session\SessionSchema $schema
     * @return string
     */
    protected abstract function getMigrationSql( SessionSchema $schema ): string;


    /** @inheritDoc */
    public function migrate( SessionSchema $schema = new SessionSchema() ): void {

        try {
            $sql = $this->migrationSqlCommand === null ? $this->getMigrationSql( $schema ) : $this->migrationSqlCommand;
            $this->pdo->exec( $sql );
        } catch ( PDOException $e ) {
            throw new SessionStorageException( 'Error migrating the database for session handling:  ' . $e->getMessage() , 0, $e );
        }
    }

}