<?php
declare(strict_types=1);

namespace phputil\session;

use \PDO;
use \PDOException;

/**
 * PDO-based schema adapter.
 *
 * @author Thiago Delgado Pinto
 */
abstract class PdoBasedSchemaAdapter implements SchemaAdapter {

    /**
     * Constructor
     * @param \PDO $pdo Database connection
     * @param string|null $alternativeSqlCommand Command to replace the one returned by `getMigrationSql()`. Optional, it is `null` by default.
     */
    public function __construct(
        protected readonly PDO $pdo,
        protected readonly ?string $alternativeSqlCommand = null,
    ) {
    }

    /**
     * Migration SQL command. Note that commands *must have* `IF NOT EXISTS`.
     *
     * @param \phputil\session\Schema $schema
     * @return string
     */
    protected abstract function getMigrationSql( Schema $schema ): string;


    /** @inheritDoc */
    public function migrate( Schema $schema = new Schema() ): string {

        try {
            $sql = $this->alternativeSqlCommand === null ? $this->getMigrationSql( $schema ) : $this->alternativeSqlCommand;
            $this->pdo->exec( $sql );
            return $sql;
        } catch ( PDOException $e ) {
            throw new SchemaException( 'Error migrating the database for session handling:  ' . $e->getMessage() , 0, $e );
        }
    }

}