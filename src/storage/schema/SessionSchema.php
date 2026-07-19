<?php
declare(strict_types=1);

namespace phputil\session;

/**
 * Session schema, used to create database tables.
 *
 * @author Thiago Delgado Pinto
 */
class SessionSchema {

    public string $tableName = 'session';

    public string $schemaVersion = 'schema_version';
    public string $id = 'id';
    public string $sid = 'sid';
    public string $data = 'data';
    public string $expiration = 'expiration';
    public string $active = 'active';
    public string $creation = 'creation';
    public string $update = 'update';

}