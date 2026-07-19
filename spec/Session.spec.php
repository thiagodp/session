<?php
declare( strict_types=1 );

namespace phputil\session;

use function Kahlan\{describe, it, expect};

/** @author Thiago Delgado Pinto */
describe( Session::class, function() {

    beforeEach( function() {
        $this->idGenerator = new SecureSessionIdGenerator();
        $this->memStorage = new MemoryBasedSessionStorage();
    } );

    describe( 'start', function() {

        it( 'creates a new session when an id is not found by the id handler', function() {

            $idHandler = new FakeSessionIdTransport();

            $s = new Session(
                $idHandler,
                $this->memStorage,
                $this->idGenerator,
            );

            $s->start();
            expect( $s->getId() )->not->toBeNull();
        } );


        it( 'retrieves an existing session', function() {

            $sessionId = '123';
            $idHandler = new FakeSessionIdTransport( $sessionId );

            $obj = new SessionData( [], time() );
            $this->memStorage->sessions[ $sessionId ] = $obj;

            $s = new Session(
                $idHandler,
                $this->memStorage,
                $this->idGenerator,
                ActionForExpiredSessions::DO_NOTHING
            );

            $sessionData = $s->start();
            expect( $sessionData )->toBe( $obj ); // Same object
        } );


        it( 'creates a new session data when it is not found in the storage', function() {

            $sessionId = '123';
            $idHandler = new FakeSessionIdTransport( $sessionId );

            $s = new Session(
                $idHandler,
                $this->memStorage,
                $this->idGenerator,
                ActionForExpiredSessions::DO_NOTHING
            );

            $sessionData = $s->start();
            expect( $sessionData )->not->toBeNull();
        } );


        it( 'generates a new session id when it is not found in the storage', function() {

            $sessionId = '123';
            $idHandler = new FakeSessionIdTransport( $sessionId );

            $generatedSessionId = '456';
            $fakeIdGenerator = new FakeSessionIdGenerator( $generatedSessionId );

            $s = new Session(
                $idHandler,
                $this->memStorage,
                $fakeIdGenerator,
                ActionForExpiredSessions::DO_NOTHING
            );

            $s->start();
            expect( $s->getId() )->toEqual( $generatedSessionId );
        } );


        it( 'can delete expired sessions', function() {

            $sessionId = '123';
            $idHandler = new FakeSessionIdTransport( $sessionId );

            $expiration = time() - 1; // sec

            $expiredSessionData = new SessionData( [], $expiration );
            $this->memStorage->sessions[ $sessionId ] = $expiredSessionData;

            $generatedSessionId = '456';
            $fakeIdGenerator = new FakeSessionIdGenerator( $generatedSessionId );

            $s = new Session(
                $idHandler,
                $this->memStorage,
                $fakeIdGenerator,
                ActionForExpiredSessions::DELETE_ALL
            );

            $sessionData = $s->start();

            expect( $s->getId() )->not->toEqual( $sessionId );
            expect( $sessionData )->not->toBe( $expiredSessionData );

            expect( $s->getId() )->toEqual( $generatedSessionId );
        } );



        it( 'can inactivate expired sessions', function() {

            $sessionId = '123';
            $idHandler = new FakeSessionIdTransport( $sessionId );

            $expiration = time() - 1; // sec

            $expiredSessionData = new SessionData( [], $expiration );
            $this->memStorage->sessions[ $sessionId ] = $expiredSessionData;

            $generatedSessionId = '456';
            $fakeIdGenerator = new FakeSessionIdGenerator( $generatedSessionId );

            $s = new Session(
                $idHandler,
                $this->memStorage,
                $fakeIdGenerator,
                ActionForExpiredSessions::INACTIVATE_ALL
            );

            $sessionData = $s->start();

            expect( $s->getId() )->toEqual( $sessionId );
            expect( $sessionData )->toBe( $expiredSessionData );
            expect( $sessionData->active )->toBeFalsy();
        } );


        it( 'can start with a session data', function() {

            $sessionId = '123';
            $idHandler = new FakeSessionIdTransport( $sessionId );

            $data = new SessionData( [] );

            $s = new Session(
                $idHandler,
                $this->memStorage,
                $this->idGenerator,
                ActionForExpiredSessions::DO_NOTHING
            );

            $sessionData = $s->start( $data ); // <--

            expect( $sessionData )->toBe( $data ); // Same object
        } );


        it( 'can force a new session id', function() {

            $sessionId = '123';
            $idHandler = new FakeSessionIdTransport( $sessionId );

            $data = new SessionData( [] );
            $this->memStorage->sessions[ $sessionId ] = $data;

            $generatedSessionId = '456';
            $fakeIdGenerator = new FakeSessionIdGenerator( $generatedSessionId );

            $s = new Session(
                $idHandler,
                $this->memStorage,
                $fakeIdGenerator,
                ActionForExpiredSessions::DO_NOTHING
            );

            $s->start( null, true );

            expect( $s->getId() )->toEqual( $generatedSessionId );
        } );



        it( 'can force a new session id, but it keeps the given data', function() {

            $sessionId = '123';
            $idHandler = new FakeSessionIdTransport( $sessionId );

            $data = new SessionData( [] );
            $this->memStorage->sessions[ $sessionId ] = $data;

            $generatedSessionId = '456';
            $fakeIdGenerator = new FakeSessionIdGenerator( $generatedSessionId );

            $s = new Session(
                $idHandler,
                $this->memStorage,
                $fakeIdGenerator,
                ActionForExpiredSessions::DO_NOTHING
            );

            $sessionData = $s->start( $data, true ); // <--

            expect( $sessionData )->toBe( $data ); // Same object
            expect( $s->getId() )->toEqual( $generatedSessionId );
        } );


        it( 'can create sessions with negative expiration', function() {

            $sessionId = '123';
            $idHandler = new FakeSessionIdTransport( $sessionId );

            $s = new Session(
                $idHandler,
                $this->memStorage,
                $this->idGenerator,
                ActionForExpiredSessions::DO_NOTHING,
                -1 // <--
            );

            $sessionData = $s->start();

            $now = time();
            expect( $sessionData->expiration )->toBeLessThan( $now );
        } );

    } );


    describe( 'getId', function() {

        it( 'returns null when the session is not started', function() {

            $s = new Session(
                new FakeSessionIdTransport(),
                $this->memStorage,
                $this->idGenerator,
            );

            expect( $s->getId() )->toBeNull();
        } );

    } );


    describe( 'getData', function() {

        it( 'returns null when the session is not started', function() {

            $s = new Session(
                new FakeSessionIdTransport(),
                $this->memStorage,
                $this->idGenerator,
            );

            expect( $s->getData() )->toBeNull();
        } );

    } );


    describe( 'updateData', function() {

        it( 'cannot update anything if the session is not started', function() {

            $s = new Session(
                new FakeSessionIdTransport( '123' ),
                $this->memStorage,
                $this->idGenerator,
            );

            expect( function() use ( $s ) {
                $sessionData = new SessionData( [ 'hello' => 'world' ] );
                $s->updateData( $sessionData );
            } )->toThrow();

            expect( $s->getData() )->toBeNull();
        } );


        it( 'updates the data if the session is started', function() {

            $s = new Session(
                new FakeSessionIdTransport( '123' ),
                $this->memStorage,
                $this->idGenerator,
            );

            $s->start();

            $newSessionData = new SessionData( [ 'hello' => 'world' ] );
            $s->updateData( $newSessionData );

            expect( $s->getData() )->toBe( $newSessionData ); // Same object
        } );

    } );


    describe( 'postponeExpirationTo', function() {

        it( 'does not postpone when the session is not started', function() {

            $s = new Session(
                new FakeSessionIdTransport( '123' ),
                $this->memStorage,
                $this->idGenerator,
            );

            expect( function() use ( $s ) {
                $now = time();
                $s->postponeExpirationTo( $now );
            } )->toThrow();

            expect( $s->getData() )->toBeNull();
        } );


        it( 'also modifies the "update" field', function() {

            $s = new Session(
                new FakeSessionIdTransport( '123' ),
                $this->memStorage,
                $this->idGenerator,
            );

            $s->start();

            $expiration = time() + 1; // sec

            $now = time();
            $s->postponeExpirationTo( $expiration, [], $now );

            expect( $s->getData()->expiration )->toBe( $expiration ); // Same object
            expect( $s->getData()->update )->toBe( $now ); // Same object
        } );

    } );


    describe( 'destroy', function() {

        it( 'throws an exception if the session is not started', function() {

            $s = new Session(
                new FakeSessionIdTransport( '123' ),
                $this->memStorage,
                $this->idGenerator,
            );

            expect( function() use ( $s ) {
                $s->destroy();
            } )->toThrow();
        } );


        it( 'ignores if the session is not in the storage anymore', function() {

            $idHandler = new FakeSessionIdTransport( '123' );

            $s = new Session(
                $idHandler,
                $this->memStorage,
                $this->idGenerator,
            );

            $s->start();
            $this->memStorage->delete( $s->getId() );

            expect( function() use ( $s ) {
                $s->destroy();
            } )->not->toThrow();
        } );


        it( 'removes the session from the storage', function() {

            $s = new Session(
                new FakeSessionIdTransport( '123' ),
                $this->memStorage,
                $this->idGenerator,
            );

            $s->start();
            $sessionId = $s->getId();

            $s->destroy();

            expect( isset( $this->memStorage->sessions[ $sessionId ] ) )->toBeFalsy();
        } );


        it( 'clears the data from the session', function() {

            $s = new Session(
                new FakeSessionIdTransport( '123' ),
                $this->memStorage,
                $this->idGenerator,
            );

            $s->start();
            $s->destroy();

            expect( $s->getData() )->toBeNull();
        } );


        it( 'clears the id from the session', function() {

            $s = new Session(
                new FakeSessionIdTransport( '123' ),
                $this->memStorage,
                $this->idGenerator,
            );

            $s->start();
            $s->destroy();

            expect( $s->getId() )->toBeNull();
        } );

    } );


    describe( 'regenerateId', function() {

        it( 'does not regenerate if the session is not started', function() {

            $s = new Session(
                new FakeSessionIdTransport( '123' ),
                $this->memStorage,
                $this->idGenerator,
            );

            expect( function() use ( $s ) {
                $s->regenerateId();
            } )->toThrow();
        } );


        it( 'does not regenerate if the session is not started', function() {

            $idHandler = new FakeSessionIdTransport( '123' );

            $s = new Session(
                $idHandler,
                $this->memStorage,
                $this->idGenerator,
            );

            $data = $s->start();
            $id = $s->getId();

            $idHandler->sessionId = '456';

            $newData = $s->regenerateId();
            $newId = $s->getId();

            expect( $id )->not->toEqual( $newId );
            expect( $newData )->toBe( $data ); // Same object
        } );

    } );

} );