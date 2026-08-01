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
     * Creates the session table if it does not exist. Changes the schema if needed. Returns the executed SQL command.
     *
     * @param \phputil\session\Schema $schema
     * @return string
     *
     * @throws \phputil\session\SchemaException
     */
    public function migrate( Schema $schema = new Schema() ): string;

}