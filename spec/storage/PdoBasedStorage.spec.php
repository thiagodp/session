<?php
declare( strict_types=1 );

namespace phputil\session;

use function Kahlan\{afterAll, allow, beforeAll, beforeEach, describe, it, expect};
use Kahlan\Plugin\Double;


/** @author Thiago Delgado Pinto */
describe( PdoBasedStorage::class, function(): void {

    // $this->dir = __DIR__ . '/sqlite_data/';
    // $this->dbPath = $this->dir . 'db_test.sqlite';
    $this->dbPath = __DIR__ . '/db_test.sqlite';
    $this->storage = null;

    beforeAll( function(): void {

        \date_default_timezone_set( 'America/Sao_Paulo' );
        // @\mkdir( $this->dir, 0777, true );

        $this->pdo = new \PDO( 'sqlite:' . $this->dbPath );

        $adapter = new SqliteSchemaAdapter( $this->pdo );
        $adapter->migrate();
    } );

    beforeEach( function() {
        $this->pdo->exec( 'DELETE FROM session' );
    } );


    afterAll( function(): void {
        $this->pdo = null;
        @\unlink( $this->dbPath ); // Deletes the database
    } );


    describe( '#detectIdentifierWrapper', function (): void {

        beforeEach( function (): void {
            $this->pdoMock = Double::instance( [
                'extends' => \PDO::class,
                'methods' => ['__construct'], // <- important
            ] );
        } );

        it( 'detects the identifier for MySQL', function (): void {

            allow( $this->pdoMock )->toReceive( 'getAttribute' )->andReturn( 'mysql' );

            $storage = new PdoBasedStorage( $this->pdoMock );
            $wrapper = $storage->detectIdentifierWrapper();
            expect( $wrapper )->toEqual( PdoBasedStorage::BACKTICK_WRAPPER );
        } );


        it( 'detects the identifier for SQLite', function (): void {

            allow( $this->pdoMock )->toReceive( 'getAttribute' )->andReturn( 'sqlite' );

            $storage = new PdoBasedStorage( $this->pdoMock );
            $wrapper = $storage->detectIdentifierWrapper();
            expect( $wrapper )->toEqual( PdoBasedStorage::BACKTICK_WRAPPER );
        } );


        it( 'detects the identifier for PostgreSQL', function (): void {

            allow( $this->pdoMock )->toReceive( 'getAttribute' )->andReturn( 'pgsql' );

            $storage = new PdoBasedStorage( $this->pdoMock );
            $wrapper = $storage->detectIdentifierWrapper();
            expect( $wrapper )->toEqual( '"' );
        } );

    } );


    describe( '#adaptWrapper', function (): void {

        it( 'converts backticks to the detected identifier wrapper', function (): void {

            $pdoMock = Double::instance( [
                'extends' => \PDO::class,
                'methods' => ['__construct'], // <- important
            ] );

            allow( $pdoMock )->toReceive( 'getAttribute' )->andReturn( 'pgsql' );

            $storage = new PdoBasedStorage( $pdoMock );

            $sql = $storage->adaptWrapper( 'SELECT `foo` FROM `bar`' );

            expect( $sql )->toEqual( 'SELECT "foo" FROM "bar"' );
        } );

    } );


    it( 'can write and read session data', function (): void {

        $storage = new PdoBasedStorage( $this->pdo );

        $now = \time();
        $sessionId = 'abc123';
        $session = new Session( $sessionId, [ 'foo' => 'bar' ], true, $now, $now, $now );

        $storage->write( $session );
        $sessionRead = $storage->read( $sessionId );

        expect( serialize( $sessionRead ) )->toEqual( serialize( $session ) );
    } );


    describe( '#read', function (): void {

        it( 'returns null when a session is not found', function (): void {
            $storage = new PdoBasedStorage( $this->pdo );
            $session = $storage->read( 'notFound' );
            expect( $session )->toBeNull();
        } );

        it( 'can read stored sessions', function(): void {

            $storage = new PdoBasedStorage( $this->pdo );
            $now = \time();

            $session1 = new Session( 'a123', [ 'foo' => 'bar' ], true, $now, $now, $now );
            $storage->write( $session1 );

            $session2 = new Session( 'b456', [ 'zoo' => 'baz' ], true, $now + 1, $now, $now );
            $storage->write( $session2 );

            $newSession1 = $storage->read( $session1->sid );
            $newSession2 = $storage->read( $session2->sid );

            expect( $newSession1->expiration )->toEqual( $now );
            expect( $newSession2->expiration )->toEqual( $now + 1 );
        } );

    } );


    describe( '#write', function(): void {

        it( 'throws only StorageException', function(): void {

            $pdoMock = Double::instance( [
                'extends' => \PDO::class,
                'methods' => ['__construct'], // <- important
                'fakeMethods' => [
                    'getAttribute' => fn( mixed $key ) => 'sqlite',
                    'prepare' => fn( string $sql, mixed ...$args ) =>  throw new \PDOException( 'Oouch' )
                ]
            ] );

            $storage = new PdoBasedStorage( $pdoMock );

            expect( function() use ( $storage ): void {

                $storage->write( new Session( 'Id' ) );

            } )->toThrow( new StorageException() );
        } );

    } );


    describe( '#updateSessionId', function(): void {

        it( 'returns true when the session is found to update', function (): void {
            $storage = new PdoBasedStorage( $this->pdo );

            $now = \time();
            $oldSessionId = 'A1';
            $session = new Session( $oldSessionId, [ 'foo' => 'bar' ], true, $now, $now, $now );

            $storage->write( $session );

            $newSessionId = 'A2';
            $found = $storage->updateSessionId( $oldSessionId, $newSessionId );

            $newSession = $storage->read( $newSessionId );

            expect( $found )->toBeTruthy();
            expect( $newSession->sid )->toEqual( $newSessionId );
        } );


        it( 'returns false when the session is not found', function (): void {
            $storage = new PdoBasedStorage( $this->pdo );

            $found = $storage->updateSessionId( 'Old', 'New' );

            expect( $found )->toBeFalsy();
        } );


        it( 'throws only StorageException', function(): void {

            $pdoMock = Double::instance( [
                'extends' => \PDO::class,
                'methods' => ['__construct'], // <- important
                'fakeMethods' => [
                    'getAttribute' => fn( mixed $key ) => 'sqlite',
                    'prepare' => fn( string $sql, mixed ...$args ) =>  throw new \PDOException( 'Oouch' )
                ]
            ] );

            // allow( $pdoMock )->toReceive( 'getAttribute' )->andReturn( 'sqlite' );

            $storage = new PdoBasedStorage( $pdoMock );

            expect( function() use ( $storage ): void {

                $storage->updateSessionId( 'Old', 'New' );

            } )->toThrow( new StorageException() );
        } );

    } );


    describe( '#updateForPostponing', function(): void {

        it( 'can update a session for postponing it', function (): void {
            $storage = new PdoBasedStorage( $this->pdo );

            $now = \time();
            $sessionId = 'A3';
            $session = new Session( $sessionId, [ 'foo' => 'bar' ], true, $now, $now, $now );

            $storage->write( $session );

            $postponedSession = $session->clone()->postpone( 10 )->touch( $now - 1 );

            $found = $storage->updateForPostponing( $postponedSession ); // write

            $readSession = $storage->read( $session->sid );

            expect( $found )->toBeTruthy();

            expect( $readSession->expiration )->toEqual( $postponedSession->expiration );
            expect( $readSession->update )->toEqual( $postponedSession->update );

            expect( $readSession->expiration )->toEqual( $now + 10 );
            expect( $readSession->update )->toEqual( $now - 1 );
        } );


        it( 'throws only StorageException', function(): void {

            $pdoMock = Double::instance( [
                'extends' => \PDO::class,
                'methods' => ['__construct'], // <- important
                'fakeMethods' => [
                    'getAttribute' => fn( mixed $key ) => 'sqlite',
                    'prepare' => fn( string $sql, mixed ...$args ) =>  throw new \PDOException( 'Oouch' )
                ]
            ] );

            $storage = new PdoBasedStorage( $pdoMock );

            expect( function() use ( $storage ): void {

                $storage->updateForPostponing( new Session( 'Id' ) );

            } )->toThrow( new StorageException() );
        } );

    } );

    describe( '#delete', function (): void {

        it( 'returns true when it finds the session for deletion', function (): void {
            $storage = new PdoBasedStorage( $this->pdo );

            $now = \time();
            $sessionId = 'A4';
            $session = new Session( $sessionId, [ 'foo' => 'bar' ], true, $now, $now, $now );

            $storage->write( $session );
            $result = $storage->delete( $sessionId );
            expect( $result )->toBeTruthy();
        } );


        it( 'returns false when it does not find the session for deletion', function (): void {
            $storage = new PdoBasedStorage( $this->pdo );

            $now = \time();
            $sessionId = 'A5';
            $session = new Session( $sessionId, [ 'foo' => 'bar' ], true, $now, $now, $now );

            $storage->write( $session );
            $result = $storage->delete( 'notFound' );
            expect( $result )->toBeFalsy();
        } );


        it( 'throws only StorageException', function(): void {

            $pdoMock = Double::instance( [
                'extends' => \PDO::class,
                'methods' => ['__construct'], // <- important
                'fakeMethods' => [
                    'getAttribute' => fn( mixed $key ) => 'sqlite',
                    'prepare' => fn( string $sql, mixed ...$args ) =>  throw new \PDOException( 'Oouch' )
                ]
            ] );

            $storage = new PdoBasedStorage( $pdoMock );

            expect( function() use ( $storage ): void {

                $storage->delete( 'Id' );

            } )->toThrow( new StorageException() );
        } );

    } );



    describe( '#deleteAllExpired', function(): void {

        it( 'can delete all expired sessions', function (): void {
            $storage = new PdoBasedStorage( $this->pdo );

            $now = \time();

            $sessions = [
                new Session( 'a', [ 'foo' => 'A' ], true, $now, $now, $now ), // Expired
                new Session( 'b', [ 'foo' => 'B' ], true, $now + 1, $now, $now ), // NOT expired
                new Session( 'c', [ 'foo' => 'C' ], true, $now, $now, $now ), // Expired
            ];

            foreach ( $sessions as $s ) {
                $storage->write( $s );
            }

            $result = $storage->deleteAllExpired( $now );
            expect( $result )->toEqual( 2 );
        } );


        it( 'throws only StorageException', function(): void {

            $pdoMock = Double::instance( [
                'extends' => \PDO::class,
                'methods' => ['__construct'], // <- important
                'fakeMethods' => [
                    'getAttribute' => fn( mixed $key ) => 'sqlite',
                    'prepare' => fn( string $sql, mixed ...$args ) =>  throw new \PDOException( 'Oouch' )
                ]
            ] );

            $storage = new PdoBasedStorage( $pdoMock );

            expect( function() use ( $storage ): void {

                $storage->deleteAllExpired();

            } )->toThrow( new StorageException() );
        } );

    } );


    describe( '#inactivateAllExpired', function(): void {


        it( 'can inactivate all expired', function (): void {
            $storage = new PdoBasedStorage( $this->pdo );

            $now = \time();

            $sessions = [
                new Session( 'd', [ 'foo' => 'D' ], true, $now, $now, $now ), // Expired
                new Session( 'e', [ 'foo' => 'E' ], true, $now + 1, $now, $now ), // NOT expired
                new Session( 'f', [ 'foo' => 'F' ], true, $now, $now, $now ), // Expired
            ];

            foreach ( $sessions as $s ) {
                $storage->write( $s );
            }

            $result = $storage->inactivateAllExpired( $now );
            expect( $result )->toEqual( 2 );
        } );


        it( 'throws only StorageException', function(): void {

            $pdoMock = Double::instance( [
                'extends' => \PDO::class,
                'methods' => ['__construct'], // <- important
                'fakeMethods' => [
                    'getAttribute' => fn( mixed $key ) => 'sqlite',
                    'prepare' => fn( string $sql, mixed ...$args ) =>  throw new \PDOException( 'Oouch' )
                ]
            ] );

            $storage = new PdoBasedStorage( $pdoMock );

            expect( function() use ( $storage ): void {

                $storage->inactivateAllExpired();

            } )->toThrow( new StorageException() );
        } );

    } );



    it( 'accepts a function to convert sessions to records', function(): void {

        $f = function( Session $s ): array {
            $r = $s->toArray();
            $r[ 'data' ] = \serialize( $r[ 'data' ] ); // Mandatory
            $r[ 'active' ] = false; // Always converts as false <<<
            return $r;
        };

        $storage = new PdoBasedStorage( $this->pdo, new Schema(), $f );

        $now = \time();
        $sessionId = 'A6';
        $session = new Session( $sessionId, [ 'foo' => 'bar' ], true, $now, $now, $now );

        $storage->write( $session ); // It uses the given function, that makes 'active' be saved as false

        $readSession = $storage->read( $sessionId );
        expect( $readSession->active )->toBeFalsy();
    } );


    it( 'accepts a function to convert sessions to records, but the function must serialize the "data" attribute', function(): void {

        $f = fn( Session $s ): array => $s->toArray(); // It does not serialize "data" (!)

        $storage = new PdoBasedStorage( $this->pdo, new Schema(), $f );

        $now = \time();
        $sessionId = 'A7';
        $session = new Session( $sessionId, [ 'foo' => 'bar' ], true, $now, $now, $now );

        expect( function() use ( $storage, $session ): void {
            $storage->write( $session ); // It uses the given function
        } )->toThrow();
    } );



    it( 'accepts a function to convert records to sessions', function(): void {

        /** @var array{sid: string, data: string, active: int, expiration: int, creation: int, update: int} $r */
        $f = function( array $r ): Session {

            $data = (array) \unserialize( $r['data'] ); // Mandatory

            // Session's active is always false
            return new Session( $r['sid'], $data, false, $r['expiration'], $r['creation'], $r['update'] );
        };

        $storage = new PdoBasedStorage( $this->pdo, new Schema(), null, $f );

        $now = \time();
        $sessionId = 'A8';
        $session = new Session( $sessionId, [ 'foo' => 'bar' ], true, $now, $now, $now );

        $storage->write( $session );

        $readSession = $storage->read( $sessionId ); // It uses the given function, that makes 'active' be read as false

        expect( $readSession->active )->toBeFalsy();
    } );



    it( 'accepts a function to convert records to sessions, but the function must get "data" as an array', function(): void {

        /** @var array{sid: string, data: string, active: int, expiration: int, creation: int, update: int} $r */
        $f = fn( array $r ): Session => new Session( $r['sid'], $r['data'], $r['active'] == 1, $r['expiration'], $r['creation'], $r['update'] );

        $storage = new PdoBasedStorage( $this->pdo, new Schema(), null, $f );

        $now = \time();
        $sessionId = 'A9';
        $session = new Session( $sessionId, [ 'foo' => 'bar' ], true, $now, $now, $now );

        $storage->write( $session );

        expect( function() use ( $storage, $sessionId ): void {
            $storage->read( $sessionId ); // It uses the given function
        } )->toThrow();
    } );

} );