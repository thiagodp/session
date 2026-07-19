<?php
declare( strict_types=1 );

namespace phputil\session;

use function Kahlan\{afterAll, afterEach, beforeEach, describe, it, expect};

/** @author Thiago Delgado Pinto */
describe( MySqlSchemaAdapter::class, function(): void {

    $this->dbName = '__session_test__';

    beforeEach( function(): void {
        $this->pdo = new \PDO( "mysql:dbname={$this->dbName};host=localhost;charset=utf8", 'root', 'root' );
    } );

    afterEach( function(): void {
        $this->pdo = null;
    } );

    it( 'can setup', function (): void {
        $adapter = new MySqlSchemaAdapter( $this->pdo );
        expect( function() use ( $adapter ): void {
            $adapter->migrate();
        } )->not->toThrow();
    } );


    it( 'can run twice without errors', function (): void {
        $adapter = new MySqlSchemaAdapter( $this->pdo );
        expect( function() use ( $adapter ): void {
            $adapter->migrate();
            $adapter->migrate();
        } )->not->toThrow();
    } );


} );