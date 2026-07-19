<?php
declare(strict_types=1);

namespace phputil\session;

use \PDO;

class MySqlSchemaAdapter extends BaseSchemaAdapter {

    public function __construct(
        readonly PDO $pdo,
        readonly ?string $migrationSqlCommand = null,
        protected readonly int $idLength = DEFAULT_ID_LENGTH,
    ) {
        parent::__construct( $pdo, $migrationSqlCommand );
        if ( $idLength < MINIMUM_ID_LENGTH ) {
            throw new \InvalidArgumentException( 'Minimum id length is ' . MINIMUM_ID_LENGTH );
        }
    }

    /** @inheritDoc */
    protected function getMigrationSql( SessionSchema $schema ): string {

        $engine = 'INNODB';
        $charset = 'utf8mb4';
        $collate = 'utf8mb4_unicode_ci';

        if ( $schema instanceof MySqlSessionSchema ) {
            $engine = $schema->tableEngine;
            $charset = $schema->tableCharset;
            $collate = $schema->tableCollate;
        }

        $len = $this->idLength;
        $sql = <<<SQL
            CREATE TABLE IF NOT EXISTS `{$schema->tableName}` (
                `{$schema->id}`             INT             AUTO_INCREMENT PRIMARY KEY,
                `{$schema->sid}`            CHAR({$len})    NOT NULL UNIQUE,
                `{$schema->schemaVersion}`  INT             DEFAULT 1,
                `{$schema->active}`         TINYINT(1)      DEFAULT 1,
                `{$schema->data}`           TEXT            DEFAULT '',
                `{$schema->creation}`       INT             DEFAULT 0,
                `{$schema->update}`         INT             DEFAULT 0,
                `{$schema->expiration}`     INT             DEFAULT 0,
                PRIMARY KEY( `{$schema->id}` )
            ) ENGINE={$engine} CHARACTER SET {$charset} COLLATE {$collate};

            CREATE INDEX IF NOT EXISTS idx_session__expiration
            ON `{$schema->tableName}` ( `{$schema->expiration}` );
        SQL;

        return $sql;
    }

}