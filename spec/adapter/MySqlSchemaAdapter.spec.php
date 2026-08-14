<?php
declare( strict_types=1 );

namespace phputil\session;

use function Kahlan\{afterAll, afterEach, beforeEach, describe, it, expect};
use Kahlan\Plugin\Double;


/** @author Thiago Delgado Pinto */
describe( MySqlSchemaAdapter::class, function(): void {

    $this->dbName = '__session_test__';
    $this->dbPort = 3307; // avoids conflicting with 3306

    beforeEach( function(): void {

        // No database specified - needed to create a database
        $this->pdo = new \PDO( "mysql:host=127.0.0.1;charset=utf8;port={$this->dbPort}", 'root', 'root' );

        // Create a database
        $db = $this->dbName;
        $sql = <<<SQL
            CREATE DATABASE IF NOT EXISTS `{$db}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
            USE `{$db}`;
        SQL;
        $this->pdo->exec( $sql );

        // Connects to the created database
        $this->pdo = new \PDO( "mysql:dbname={$this->dbName};host=127.0.0.1;charset=utf8;port={$this->dbPort}", 'root', 'root' );
    } );

    afterEach( function(): void {
        $this->pdo = null;
    } );

    it( 'can migrate the database', function (): void {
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


    it( 'accepts an alternative SQL command', function (): void {
        $newSql = 'SELECT 1;';
        $adapter = new MySqlSchemaAdapter( $this->pdo, $newSql );
        $sql = '';

        expect( function() use ( $adapter, &$sql ): void {
            $sql = $adapter->migrate();
        } )->not->toThrow();

        expect( $sql )->toEqual( $newSql );
    } );


    it( 'accepts a MySqlSchema', function (): void {

        $adapter = new MySqlSchemaAdapter( $this->pdo );

        $schema = new MySqlSchema();
        $schema->tableEngine = 'MEMORY'; // Default is INNODB

        $sql = '';

        expect( function() use ( $adapter, &$sql, $schema ): void {
            $sql = $adapter->migrate( $schema );
        } )->not->toThrow();

        expect( $sql )->toContain( $schema->tableEngine );
    } );


    describe( '#migrate', function(): void {

        it( 'throws only SchemaException', function(): void {

            $pdoMock = Double::instance( [
                'extends' => \PDO::class,
                'methods' => ['__construct'], // <- important
                'fakeMethods' => [
                    'exec' => fn( string $sql, mixed ...$args ) =>  throw new \PDOException( 'Oouch' )
                ]
            ] );

            $adapter = new MySqlSchemaAdapter( $pdoMock );

            expect( function() use ( $adapter ): void {

                $adapter->migrate();

            } )->toThrow( new SchemaException() );
        } );

    } );


} );