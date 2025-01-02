<?php
namespace phputil\session;

class MySQLSchema implements RelationalStorageSchema {

    public function __construct(
        private string $sessionTable = 'session',
        private string $sessionDataTable = 'session_data'
    ) {}

    function sessionTableName(): string {
        return $this->sessionTable;
    }

    function sessionDataTableName(): string {
        return $this->sessionDataTable;
    }

    function sessionSequenceName(): ?string {
        return null;
    }

    function sessionTableExistsSQL(): string {
        $table = $this->sessionTableName();
        return "SELECT 1 FROM $table LIMIT 1";
    }

    function sessionDataTableExistsSQL(): string {
        $table = $this->sessionDataTableName();
        return "SELECT 1 FROM $table LIMIT 1";
    }

    function sessionTableCreationSQL(): string {
        $table = $this->sessionTableName();
        return <<<SQL
            CREATE TABLE IF NOT EXISTS $table (
                id          INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                sid         CHAR(40) NOT NULL,
                created_at  INT DEFAULT 0,
                updated_at  INT DEFAULT 0,
                expiration  INT DEFAULT -1,
                CONSTRAINT unq_{$table}__sid UNIQUE ( sid )
            ) ENGINE=INNODB;
        SQL;
    }

    function sessionDataTableCreationSQL(): string {
        $sessionTable = $this->sessionTableName();
        $table = $this->sessionDataTableName();
        return <<<SQL
            CREATE TABLE IF NOT EXISTS $table (
                id         INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                session_id INT NOT NULL,
                name       VARCHAR(30) NOT NULL,
                value      TEXT DEFAULT NULL,
                CONSTRAINT unq_{$table}__session_id__name
                    UNIQUE (session_id, name),
                CONSTRAINT fk_{$table}__session_id
                    FOREIGN KEY ( session_id ) REFERENCES $sessionTable ( id )
                    ON UPDATE CASCADE ON DELETE CASCADE
            ) ENGINE=INNODB;
        SQL;
    }

}