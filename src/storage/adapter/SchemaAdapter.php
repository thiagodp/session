<?php
declare(strict_types=1);

namespace phputil\session;

/**
 * Schema adapter.
 *
 * @author Thiago Delgado Pinto
 */
interface SchemaAdapter {

    /**
     * Creates the session table if it does not exist. Changes the schema if needed.
     *
     * @param SessionSchema $schema
     * @return void
     * @throws SessionStorageException
     */
    public function migrate( SessionSchema $schema = new SessionSchema() ): void;

}