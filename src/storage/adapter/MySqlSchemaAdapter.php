<?php
declare(strict_types=1);

namespace phputil\session;

use \PDO;

/**
 * MySql schema adapter.
 *
 * @author Thiago Delgado Pinto
 */
class MySqlSchemaAdapter extends PdoBasedSchemaAdapter {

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

        $engine = 'INNODB';
        $charset = 'utf8mb4';
        $collate = 'utf8mb4_unicode_ci';

        if ( $schema instanceof MySqlSchema ) {
            $engine = $schema->tableEngine;
            $charset = $schema->tableCharset;
            $collate = $schema->tableCollate;
        }

        $len = $this->sidFieldLength;
        $sql = <<<SQL
            CREATE TABLE IF NOT EXISTS `{$schema->tableName}` (
                `{$schema->id}`             INT             AUTO_INCREMENT PRIMARY KEY,
                `{$schema->sid}`            CHAR({$len})    NOT NULL UNIQUE,
                `{$schema->schemaVersion}`  INT             DEFAULT 1,
                `{$schema->active}`         TINYINT(1)      DEFAULT 1,
                `{$schema->data}`           TEXT            DEFAULT '',
                `{$schema->expiration}`     INT             DEFAULT 0,
                `{$schema->creation}`       INT             DEFAULT 0,
                `{$schema->update}`         INT             DEFAULT 0
            ) ENGINE={$engine} CHARACTER SET {$charset} COLLATE {$collate};

            CREATE INDEX IF NOT EXISTS idx_session__expiration
            ON `{$schema->tableName}` ( `{$schema->expiration}` );
        SQL;

        return $sql;
    }

}