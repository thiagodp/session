<?php
declare(strict_types=1);

namespace phputil\session;

/**
 * Session table schema.
 *
 * @author Thiago Delgado Pinto
 */
class Schema {

    public string $tableName = 'session';

    /** Schema version, useful for migrating the table schema in future versions. */
    public string $schemaVersion = 'schema_version';

    /** Incremental id, not tied to the session id and useful for creating relationships with other tables in your application. */
    public string $id = 'id';

    //
    // Session persisted data
    //

    /** Session id. */
    public string $sid = 'sid';

    /** Serialized, application-defined data. */
    public string $data = 'data';
    public string $expiration = 'expiration';
    public string $active = 'active';
    public string $creation = 'creation';
    public string $update = 'update';

}