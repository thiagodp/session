<?php
declare( strict_types=1 );

namespace phputil\session;

use function Kahlan\{afterAll, afterEach, beforeEach, describe, it, expect};

/** @author Thiago Delgado Pinto */
describe( SqliteSchemaAdapter::class, function(): void {

    // $this->dir = __DIR__ . '/sqlite_data/';
    // $this->dbPath = $this->dir . '/schema_test.sqlite';
    $this->dbPath = __DIR__ . '/schema_test.sqlite';

    beforeEach( function(): void {
        // @\mkdir( $this->dir, 0777, true );
        @\unlink( $this->dbPath ); // Deletes the database

        $this->pdo = new \PDO( 'sqlite:' . $this->dbPath );
    } );

    afterEach( function(): void {
        $this->pdo = null;
    } );

    afterAll( function(): void {
        $this->pdo = null;
        @\unlink( $this->dbPath ); // Deletes the database
    } );


    it( 'can setup', function (): void {
        $adapter = new SqliteSchemaAdapter( $this->pdo );
        expect( function() use ( $adapter ): void {
            $adapter->migrate();
        } )->not->toThrow();
    } );


    it( 'can run twice without errors', function (): void {
        $adapter = new SqliteSchemaAdapter( $this->pdo );
        expect( function() use ( $adapter ): void {
            $adapter->migrate();
            $adapter->migrate();
        } )->not->toThrow();
    } );


} );