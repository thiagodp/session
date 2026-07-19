<?php
declare(strict_types=1);

namespace phputil\session;

use \PDO;

class PostgreSqlSchemaAdapter extends BaseSchemaAdapter {

    public function __construct(
        readonly PDO $pdo,
        readonly ?string $migrationSqlCommand = null,
        protected readonly int $idLength = SessionIdGenerator::DEFAULT_ID_LENGTH,
    ) {
        parent::__construct( $pdo, $migrationSqlCommand );

        if ( $idLength < SessionIdGenerator::MINIMUM_ID_LENGTH ) {
            throw new \InvalidArgumentException( 'Minimum id length is ' . SessionIdGenerator::MINIMUM_ID_LENGTH );
        }
    }

    /** @inheritDoc */
    protected function getMigrationSql( SessionSchema $schema ): string {

        $len = $this->idLength;
        $sql = <<<SQL
            CREATE TABLE IF NOT EXISTS "{$schema->tableName}" (
                "{$schema->id}"             SERIAL          PRIMARY KEY,
                "{$schema->sid}"            CHAR({$len})    UNIQUE NOT NULL,
                "{$schema->schemaVersion}"  SMALLINT        DEFAULT 1,
                "{$schema->active}"         SMALLINT        DEFAULT 1,
                "{$schema->data}"           TEXT            DEFAULT '',
                "{$schema->creation}"       INTEGER         DEFAULT 0,
                "{$schema->update}"         INTEGER         DEFAULT 0,
                "{$schema->expiration}"     INTEGER         DEFAULT 0
            );

            CREATE INDEX IF NOT EXISTS idx_session__expiration
            ON "{$schema->tableName}" ( "{$schema->expiration}" );
        SQL;

        return $sql;
    }

}