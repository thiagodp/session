<?php
namespace phputil\session;

/**
 * Utility for relational databases
 *
 * @author Thiago Delgado Pinto
 */
interface RelationalStorageSchema {

    function sessionTableName(): string;

    function sessionDataTableName(): string;

    function sessionSequenceName(): ?string;

    function sessionTableExistsSQL(): string;

    function sessionDataTableExistsSQL(): string;

    function sessionTableCreationSQL(): string;

    function sessionDataTableCreationSQL(): string;
}