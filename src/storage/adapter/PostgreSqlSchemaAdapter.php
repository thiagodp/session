<?php
declare(strict_types=1);

namespace phputil\session;

use \PDO;

/**
 * PostgreSql schema adapter.
 *
 * @author Thiago Delgado Pinto
 */
class PostgreSqlSchemaAdapter extends PdoBasedSchemaAdapter {

    /**
     * Constructor
     *
     * @param \PDO $pdo Database connection
     * @param string|null $alternativeSqlCommand Command to replace the one returned by `getMigrationSql()`. Optional.
     * @param int $sidFieldLength Length for the `sid` CHAR field. Optional.
     *
     * @throws \InvalidArgumentException If `sidFieldLength` < `IdGenerator::MINIMUM_ID_LENGTH`
     */
    public function __construct(
        PDO $pdo,
        ?string $alternativeSqlCommand = null,
        protected readonly int $sidFieldLength = IdGenerator::DEFAULT_ID_LENGTH,
    ) {
        parent::__construct( $pdo, $alternativeSqlCommand );

        if ( $sidFieldLength < IdGenerator::MINIMUM_ID_LENGTH ) {
            throw new \InvalidArgumentException( 'Minimum id length is ' . IdGenerator::MINIMUM_ID_LENGTH );
        }
    }

    /** @inheritDoc */
    protected function getMigrationSql( Schema $schema ): string {

        $len = $this->sidFieldLength;
        $sql = <<<SQL
            CREATE TABLE IF NOT EXISTS "{$schema->tableName}" (
                "{$schema->id}"             SERIAL          PRIMARY KEY,
                "{$schema->schemaVersion}"  SMALLINT        DEFAULT 1,
                "{$schema->sid}"            CHAR({$len})    UNIQUE NOT NULL,
                "{$schema->active}"         SMALLINT        DEFAULT 1,
                "{$schema->data}"           TEXT            DEFAULT '',
                "{$schema->expiration}"     INTEGER         DEFAULT 0,
                "{$schema->creation}"       INTEGER         DEFAULT 0,
                "{$schema->update}"         INTEGER         DEFAULT 0
            );

            CREATE INDEX IF NOT EXISTS idx_session__expiration
            ON "{$schema->tableName}" ( "{$schema->expiration}" );
        SQL;

        return $sql;
    }

}