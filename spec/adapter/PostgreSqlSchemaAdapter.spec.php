<?php
declare( strict_types=1 );

namespace phputil\session;

use function Kahlan\{afterAll, afterEach, beforeEach, describe, it, expect};

/** @author Thiago Delgado Pinto */
describe( PostgreSqlSchemaAdapter::class, function(): void {

    $this->dbName = '__session_test__';
    $this->dbPort = 5433; // avoids conflicting with 5432

    beforeEach( function(): void {

        // No database specified - needed to create a database
        $this->pdo = new \PDO( "pgsql:dbname=root;host=localhost;port={$this->dbPort}", 'root', 'root' );

        $db = $this->dbName;
        // Checks if the database exists
        $ps = $this->pdo->prepare( 'SELECT 1 FROM pg_database WHERE datname = :dbname' );
        $ps->execute( [ 'dbname' => $db ] );
        if ( $ps->rowCount() < 1 ) {
            // Creates the database
            $this->pdo->exec( "CREATE DATABASE \"{$db}\";" );
        }

        // Connects to the created database
        $this->pdo = new \PDO( "pgsql:dbname={$this->dbName};host=localhost;port={$this->dbPort}", 'root', 'root' );
    } );

    afterEach( function(): void {
        $this->pdo = null;
    } );

    it( 'can migrate the database', function (): void {
        $adapter = new PostgreSqlSchemaAdapter( $this->pdo );
        expect( function() use ( $adapter ): void {
            $adapter->migrate();
        } )->not->toThrow();
    } );


    it( 'can run twice without errors', function (): void {
        $adapter = new PostgreSqlSchemaAdapter( $this->pdo );
        expect( function() use ( $adapter ): void {
            $adapter->migrate();
            $adapter->migrate();
        } )->not->toThrow();
    } );


    it( 'accepts an alternative SQL command', function (): void {
        $newSql = 'SELECT 1;';
        $adapter = new PostgreSqlSchemaAdapter( $this->pdo, $newSql );
        $sql = '';

        expect( function() use ( $adapter, &$sql ): void {
            $sql = $adapter->migrate();
        } )->not->toThrow();

        expect( $sql )->toEqual( $newSql );
    } );


} );