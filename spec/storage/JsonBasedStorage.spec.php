<?php
declare( strict_types=1 );

namespace phputil\session;

use function Kahlan\{afterAll, beforeAll, beforeEach, describe, it, expect};

/** @author Thiago Delgado Pinto */
describe( JsonBasedStorage::class, function(): void {

    $this->dbPath = __DIR__ . '/db_test.json';
    $this->storage = null;

    beforeAll( function(): void {
        \date_default_timezone_set( 'America/Sao_Paulo' );
    } );

    beforeEach( function(): void {
        $this->storage = new JsonBasedStorage( $this->dbPath );
    } );

    afterEach( function(): void {
        @\unlink( $this->dbPath ); // Deletes the database
    } );



    describe( '#createSessionFromArray', function (): void {

        it( 'can convert a correct array', function (): void {

            $now = \time();
            $session = new Session( 'aaa111', [ 'foo' => 'bar' ], true, $now, $now, $now );

            $newSession = $this->storage->createSessionFromArray( $session->toArray() );

            expect( $newSession->toArray() )->toEqual( $session->toArray() );
        } );


        it( 'cannot convert an array without "sid"', function (): void {

            $now = \time();
            $session = new Session( 'aaa111', [ 'foo' => 'bar' ], true, $now, $now, $now );
            $arr = $session->toArray();
            unset( $arr['sid'] );

            expect( function() use ( &$arr ) : void {
                $this->storage->createSessionFromArray( $arr );
            } )->toThrow();
        } );


        it( 'cannot convert an array when "sid" is not a string', function (): void {

            $now = \time();
            $session = new Session( 'aaa111', [ 'foo' => 'bar' ], true, $now, $now, $now );
            $arr = $session->toArray();
            $arr['sid'] = false;

            expect( function() use ( &$arr ) : void {
                $this->storage->createSessionFromArray( $arr );
            } )->toThrow();
        } );

        it( 'cannot convert an array all but "sid" is not given', function (): void {

            $now = \time();
            $arr = ['sid' => 'aaa112'];

            $session = $this->storage->createSessionFromArray( $arr, $now );

            expect( $session->sid )->toEqual( $arr['sid'] );
            expect( $session->data )->toEqual( [] );
            expect( $session->active )->toEqual( false );
            expect( $session->expiration )->toEqual( $now );
            expect( $session->creation )->toEqual( $now );
            expect( $session->update )->toEqual( $now );
        } );

    } );


    it( 'can write and read session data', function (): void {

        $now = \time();
        $sessionId = 'abc123';
        $session = new Session( $sessionId, [ 'foo' => 'bar' ], true, $now, $now, $now );

        $this->storage->write( $session );
        $sessionRead = $this->storage->read( $sessionId );

        expect( serialize( $sessionRead ) )->toEqual( serialize( $session ) );
    } );

    describe( '#read', function (): void {

        it( 'returns null when a session is not found', function (): void {
            $session = $this->storage->read( 'notFound' );
            expect( $session )->toBeNull();
        } );

        it( 'can read stored sessions', function(): void {
            $now = \time();

            $session1 = new Session( 'a123', [ 'foo' => 'bar' ], true, $now, $now, $now );
            $this->storage->write( $session1 );

            $session2 = new Session( 'b456', [ 'zoo' => 'baz' ], true, $now + 1, $now, $now );
            $this->storage->write( $session2 );

            $newSession1 = $this->storage->read( $session1->sid );
            $newSession2 = $this->storage->read( $session2->sid );

            expect( $newSession1->expiration )->toEqual( $now );
            expect( $newSession2->expiration )->toEqual( $now + 1 );
        } );

    } );


    it( 'can update the session id', function (): void {

        $now = \time();
        $oldSessionId = 'A1';
        $session = new Session( $oldSessionId, [ 'foo' => 'bar' ], true, $now, $now, $now );

        $this->storage->write( $session );

        $newSessionId = 'A2';
        $oldWasfound = $this->storage->updateSessionId( $oldSessionId, $newSessionId );

        $newSession = $this->storage->read( $newSessionId );

        expect( $oldWasfound )->toBeTruthy();
        expect( $newSession->sid )->toEqual( $newSessionId );
    } );


    it( 'can update a session for postponing it', function (): void {

        $now = \time();
        $sessionId = 'A3';
        $session = new Session( $sessionId, [ 'foo' => 'bar' ], true, $now, $now, $now );

        $this->storage->write( $session );

        $postponedSession = $session->clone()->postpone( 10 )->touch( $now - 1 );

        $found = $this->storage->updateForPostponing( $postponedSession ); // write

        $readSession = $this->storage->read( $session->sid );

        expect( $found )->toBeTruthy();

        expect( $readSession->expiration )->toEqual( $postponedSession->expiration );
        expect( $readSession->update )->toEqual( $postponedSession->update );

        expect( $readSession->expiration )->toEqual( $session->expiration + 10 );
        expect( $readSession->update )->toEqual( $session->update - 1 );
    } );


    describe( '#delete', function (): void {

        it( 'returns true when it finds the session for deletion', function (): void {

            $now = \time();
            $sessionId = 'A4';
            $session = new Session( $sessionId, [ 'foo' => 'bar' ], true, $now, $now, $now );

            $this->storage->write( $session );
            $result = $this->storage->delete( $sessionId );
            expect( $result )->toBeTruthy();
        } );


        it( 'returns false when it does not find the session for deletion', function (): void {

            $now = \time();
            $sessionId = 'A5';
            $session = new Session( $sessionId, [ 'foo' => 'bar' ], true, $now, $now, $now );

            $this->storage->write( $session );
            $result = $this->storage->delete( 'notFound' );
            expect( $result )->toBeFalsy();
        } );

    } );



    it( 'can delete all expired', function (): void {

        $now = \time();

        $sessions = [
            new Session( 'a', [ 'foo' => 'A' ], true, $now, $now, $now ), // Expired
            new Session( 'b', [ 'foo' => 'B' ], true, $now + 1, $now, $now ), // NOT expired
            new Session( 'c', [ 'foo' => 'C' ], true, $now, $now, $now ), // Expired
        ];

        foreach ( $sessions as $s ) {
            $this->storage->write( $s );
        }

        $result = $this->storage->deleteAllExpired( $now );
        expect( $result )->toEqual( 2 );
    } );



    it( 'can inactivate all expired', function (): void {

        $now = \time();

        $sessions = [
            new Session( 'd', [ 'foo' => 'D' ], true, $now, $now, $now ), // Expired
            new Session( 'e', [ 'foo' => 'E' ], true, $now + 1, $now, $now ), // NOT expired
            new Session( 'f', [ 'foo' => 'F' ], true, $now, $now, $now ), // Expired
        ];

        foreach ( $sessions as $s ) {
            $this->storage->write( $s );
        }

        $result = $this->storage->inactivateAllExpired( $now );
        expect( $result )->toEqual( 2 );
    } );



    // it( 'accepts a function to convert sessions to records', function(): void {

    //     $f = function( Session $s ): array {
    //         $r = $s->toArray();
    //         $r[ 'data' ] = \serialize( $r[ 'data' ] ); // Mandatory
    //         $r[ 'active' ] = false; // Always converts as false <<<
    //         return $r;
    //     };

    //     $this->storage = new PdoBasedStorage( $this->pdo, new Schema(), $f );

    //     $now = \time();
    //     $sessionId = 'A6';
    //     $session = new Session( $sessionId, [ 'foo' => 'bar' ], true, $now, $now, $now );

    //     $this->storage->write( $session ); // It uses the given function, that makes 'active' be saved as false

    //     $readSession = $this->storage->read( $sessionId );
    //     expect( $readSession->active )->toBeFalsy();
    // } );


    // it( 'accepts a function to convert sessions to records, but the function must serialize the "data" attribute', function(): void {

    //     $f = fn( Session $s ): array => $s->toArray(); // It does not serialize "data" (!)

    //     $this->storage = new PdoBasedStorage( $this->pdo, new Schema(), $f );

    //     $now = \time();
    //     $sessionId = 'A7';
    //     $session = new Session( $sessionId, [ 'foo' => 'bar' ], true, $now, $now, $now );

    //     expect( function() use ( $session ): void {
    //         $this->storage->write( $session ); // It uses the given function
    //     } )->toThrow();
    // } );



    // it( 'accepts a function to convert records to sessions', function(): void {

    //     /** @var array{sid: string, data: string, active: int, expiration: int, creation: int, update: int} $r */
    //     $f = function( array $r ): Session {

    //         $data = (array) \unserialize( $r['data'] ); // Mandatory

    //         // Session's active is always false
    //         return new Session( $r['sid'], $data, false, $r['expiration'], $r['creation'], $r['update'] );
    //     };

    //     $this->storage = new PdoBasedStorage( $this->pdo, new Schema(), null, $f );

    //     $now = \time();
    //     $sessionId = 'A8';
    //     $session = new Session( $sessionId, [ 'foo' => 'bar' ], true, $now, $now, $now );

    //     $this->storage->write( $session );

    //     $readSession = $this->storage->read( $sessionId ); // It uses the given function, that makes 'active' be read as false

    //     expect( $readSession->active )->toBeFalsy();
    // } );



    // it( 'accepts a function to convert records to sessions, but the function must get "data" as an array', function(): void {

    //     /** @var array{sid: string, data: string, active: int, expiration: int, creation: int, update: int} $r */
    //     $f = fn( array $r ): Session => new Session( $r['sid'], $r['data'], $r['active'] == 1, $r['expiration'], $r['creation'], $r['update'] );

    //     $this->storage = new PdoBasedStorage( $this->pdo, new Schema(), null, $f );

    //     $now = \time();
    //     $sessionId = 'A9';
    //     $session = new Session( $sessionId, [ 'foo' => 'bar' ], true, $now, $now, $now );

    //     $this->storage->write( $session );

    //     expect( function() use ( $sessionId ): void {
    //         $this->storage->read( $sessionId ); // It uses the given function
    //     } )->toThrow();
    // } );

} );