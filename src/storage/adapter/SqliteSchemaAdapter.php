<?php
declare(strict_types=1);

namespace phputil\session;

/**
 * Sqlite schema adapter.
 *
 * @author Thiago Delgado Pinto
 */
class SqliteSchemaAdapter extends PdoBasedSchemaAdapter {

    /** @inheritDoc */
    protected function getMigrationSql( Schema $schema ): string {

        $sql = <<<SQL
            CREATE TABLE IF NOT EXISTS "{$schema->tableName}" (
                "{$schema->id}"             INTEGER     PRIMARY KEY AUTOINCREMENT NOT NULL,
                "{$schema->schemaVersion}"  INTEGER     DEFAULT 1,
                "{$schema->sid}"            TEXT        NOT NULL,
                "{$schema->active}"         INTEGER     DEFAULT 1,
                "{$schema->data}"           TEXT        DEFAULT '',
                "{$schema->expiration}"     INTEGER     DEFAULT 0,
                "{$schema->creation}"       INTEGER     DEFAULT 0,
                "{$schema->update}"         INTEGER     DEFAULT 0,

                CONSTRAINT "unq_{$schema->tableName}__sid" UNIQUE ( "{$schema->sid}" )
            );

            CREATE INDEX IF NOT EXISTS idx_session__expiration
            ON "{$schema->tableName}" ( "{$schema->expiration}" );
        SQL;

        return $sql;
    }

}