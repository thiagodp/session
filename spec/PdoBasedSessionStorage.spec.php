<?php
declare( strict_types=1 );

namespace phputil\session;

use function Kahlan\{afterAll, beforeAll, describe, it, expect};

/** @author Thiago Delgado Pinto */
describe( PdoBasedSessionStorage::class, function(): void {

    $this->dbPath = __DIR__ . '/test.sqlite';
    $this->storage = null;

    beforeAll( function(): void {

        \date_default_timezone_set( 'America/Sao_Paulo' );

        @\unlink( $this->dbPath ); // Deletes the database
        $this->pdo = new \PDO( 'sqlite:' . $this->dbPath );
        $adapter = new SqliteSchemaAdapter( $this->pdo );
        $adapter->migrate();
    } );

    afterAll( function(): void {
        $this->pdo = null;
        @\unlink( $this->dbPath ); // Deletes the database
    } );

    it( 'can write and read session data', function (): void {
        $storage = new PdoBasedSessionStorage( $this->pdo );

        $sessionId = 'abc123';
        $sessionData = new SessionData( [ 'foo' => 'bar' ] );

        $storage->write( $sessionId, $sessionData );
        $sd = $storage->read( $sessionId );
        expect( serialize( $sd ) )->toEqual( serialize( $sessionData ) );
    } );


    it( 'can delete session data', function (): void {
        $storage = new PdoBasedSessionStorage( $this->pdo );

        $sessionId = 'def567';
        $sessionData = new SessionData( [ 'foo' => 'bar' ] );

        $storage->write( $sessionId, $sessionData );
        $result = $storage->delete( $sessionId );
        expect( $result )->toBeTruthy();
    } );


    it( 'can delete all expired', function (): void {
        $storage = new PdoBasedSessionStorage( $this->pdo );

        $now = time();
        $expiration = $now - 1; // sec

        $sessions = [
            'a' => new SessionData( [ 'foo' => 'A' ], $expiration ), // Expired
            'b' => new SessionData( [ 'foo' => 'B' ] ), // NOT expired
            'c' => new SessionData( [ 'foo' => 'C' ], $expiration ), // Expired
        ];

        foreach ( $sessions as $sessionId => $s ) {
            $storage->write( $sessionId, $s );
        }

        $result = $storage->deleteAllExpired();
        expect( $result )->toBe( 2 );
    } );

} );