<?php
declare(strict_types=1);

namespace phputil\session;

/**
 * MySQL session schema
 *
 * @author Thiago Delgado Pinto
 */
class MySqlSessionSchema extends SessionSchema {

    public string $tableCharset = 'utf8mb4';
    public string $tableCollate = 'utf8mb4_unicode_ci';
    public string $tableEngine = 'INNODB';

}