<?php
declare( strict_types=1 );

namespace phputil\session;

use function Kahlan\{beforeEach, describe, it, expect};

/** @author Thiago Delgado Pinto */
describe( SessionManager::class, function(): void {

    beforeEach( function(): void {

        /** @var string|null */
        $this->sessionId = '123456';

        /** @var int */
        $this->now = \time();

        /** @var Storage */
        $this->storage = new MemoryBasedStorage();

        /** @var IdTransporter */
        $this->idTransporter = new FakeIdTransporter( $this->sessionId );

        /** @var IdGenerator */
        $this->idGenerator = new FakeIdGenerator( $this->sessionId );

        /** @var Clock */
        $this->clock = new FrozenClock( $this->now );

        /** @var SessionManager */
        $this->manager = new SessionManager(
            $this->storage,
            $this->idTransporter,
            $this->idGenerator,
            $this->clock,
        );

    } );

    describe( '#getCurrent', function(): void {

        it( 'returns null when there is no id in the transporter', function(): void {

            $this->idTransporter->sessionId = null;

            $session = $this->manager->getCurrent();

            expect( $session )->toBeNull();
        } );


        it( 'returns null when the id in the transporter is not found in the storage', function(): void {

            $this->idTransporter->sessionId = $this->sessionId;

            $session = $this->manager->getCurrent();

            expect( $session )->toBeNull();
        } );


        it( 'returns a session when the id in the transporter is in the storage', function(): void {

            $this->idTransporter->sessionId = $this->sessionId;

            $storedSession = new Session( $this->sessionId, [], true, $this->now, $this->now, $this->now );
            $this->storage->write( $storedSession );

            $session = $this->manager->getCurrent();

            expect( $session )->not->toBeNull();
            expect( $session->sid )->toEqual( $storedSession->sid );
        } );


        it( 'does not clean expired sessions when called by default', function(): void {
            $storedSession = new Session( $this->sessionId, [], true, $this->now, $this->now, $this->now ); // Expired
            $this->storage->write( $storedSession );

            $session = $this->manager->getCurrent();
            expect( $session )->not->toBeNull();
        } );


        it( 'does not clean expired sessions when called with NONE', function(): void {
            $storedSession = new Session( $this->sessionId, [], true, $this->now, $this->now, $this->now ); // Expired
            $this->storage->write( $storedSession );

            $session = $this->manager->getCurrent( Cleaning::NONE );
            expect( $session )->not->toBeNull();
        } );


        it( 'deletes expired sessions when called with DELETE', function(): void {
            $storedSession = new Session( $this->sessionId, [], true, $this->now, $this->now, $this->now ); // Expired
            $this->storage->write( $storedSession );

            $session = $this->manager->getCurrent( Cleaning::DELETE );
            expect( $session )->toBeNull();
        } );


        it( 'inactivates expired sessions when called with INACTIVE', function(): void {
            $storedSession = new Session( $this->sessionId, [], true, $this->now, $this->now, $this->now ); // Expired
            $this->storage->write( $storedSession );

            $session = $this->manager->getCurrent( Cleaning::INACTIVATE );
            expect( $session )->not->toBeNull();
            expect( $session->active )->toBeFalsy();
        } );

    } );


    describe( '#create', function(): void {

        it( 'creates a session that expires in the current time, when called without the seconds', function(): void {
            $session = $this->manager->create();
            expect( $session->expiration )->toEqual( $this->now );
        } );


        it( 'creates a session that expires in the current time plus the informed seconds', function(): void {
            $session = $this->manager->create( 1 );
            expect( $session->expiration )->toEqual( $this->now + 1 );
        } );

    } );



    describe( '#save', function(): void {

        it( 'publishes the session if not expired', function(): void {

            $this->idTransporter->sessionId = null;

            $session = new Session( $this->sessionId, [], true, $this->now + 1, $this->now, $this->now );

            $newSession = $this->manager->save( $session );

            expect( $this->idTransporter->get() )->toEqual( $newSession->sid );
        } );


        it( 'does not publish the session if expired', function(): void {

            $this->idTransporter->sessionId = null;

            $session = new Session( $this->sessionId, [], true, $this->now, $this->now, $this->now );

            $newSession = $this->manager->save( $session );

            expect( $this->idTransporter->get() )->toBeNull();
        } );


        it( 'publishes if the transporter needs publishing on every update', function(): void {

            $this->idTransporter->sessionId = null;
            $this->idTransporter->needsPublishingOnEveryUpdate = true;

            $session = new Session( $this->sessionId, [], true, $this->now + 1, $this->now, $this->now );

            $newSession = $this->manager->save( $session );

            expect( $this->idTransporter->get() )->toEqual( $newSession->sid );
        } );


        it( 'updates the session', function(): void {

            $oldUpdate = $this->now - 1;
            $session = new Session( $this->sessionId, [], true, $this->now + 1, $oldUpdate, $this->now );

            $newSession = $this->manager->save( $session );
            expect( $newSession->update )->not->toEqual( $oldUpdate );
            expect( $newSession->update )->toEqual( $this->now );
        } );

    } );


    describe( '#postpone', function(): void {

        it( 'throws an exception if the given section is inactive', function(): void {

            $session = new Session( $this->sessionId, [], false, $this->now + 1, $this->now, $this->now ); // Inactive

            expect( function() use ( $session ): void {
                $this->manager->postpone( $session, 1 );
            } )->toThrowAnExceptionWithClassName( SessionException::class );
        } );


        it( 'postpones in the given seconds', function(): void {

            $session = new Session( $this->sessionId, [], true, $this->now + 1, $this->now, $this->now );

            $newSession = $this->manager->postpone( $session->clone(), 2 );
            expect( $newSession->expiration )->toEqual( $session->expiration + 2 );
        } );


        it( 'updates the session', function(): void {

            $oldUpdate = $this->now - 1;
            $session = new Session( $this->sessionId, [], true, $this->now + 1, $oldUpdate, $this->now );

            $newSession = $this->manager->postpone( $session, 2 );
            expect( $newSession->update )->not->toEqual( $oldUpdate );
            expect( $newSession->update )->toEqual( $this->now );
        } );


        it( 'publishes the session', function(): void {

            $this->idTransporter->sessionId = null;

            $session = new Session( $this->sessionId, [], true, $this->now + 1, $this->now, $this->now );

            $newSession = $this->manager->postpone( $session, 2 );

            expect( $this->idTransporter->get() )->toEqual( $newSession->sid );
        } );

    } );


    describe( '#regenerateId', function(): void {

        it( 'updates the session id', function(): void {

            $session = new Session( $this->sessionId, [], true, $this->now + 1, $this->now, $this->now );
            $this->storage->write( $session );

            $this->idGenerator->id = '1001';

            $newSession = $this->manager->regenerateId( $this->sessionId );

            expect( $newSession->sid )->toEqual( $this->idGenerator->id );
        } );


        it( 'does not update the session "update"', function(): void {

            $oldUpdate = $this->now - 1;
            $session = new Session( $this->sessionId, [], true, $this->now + 1, $this->now, $oldUpdate );
            $this->storage->write( $session );

            $this->idGenerator->id = '1001';

            $newSession = $this->manager->regenerateId( $this->sessionId );

            expect( $newSession->sid )->toEqual( $this->idGenerator->id );
        } );


        it( 'returns null when the session id is not found in the storage for updating', function(): void {
            $newSession = $this->manager->regenerateId( $this->sessionId );
            expect( $newSession )->toBeNull();
        } );

    } );


    describe( '#destroy', function(): void {

        it( 'returns true when it removes the session from the storage', function(): void {

            $session = new Session( $this->sessionId, [], true, $this->now + 1, $this->now, $this->now );
            $this->storage->write( $session );

            $found = $this->manager->destroy( $session );
            expect( $found )->toBeTruthy();
        } );


        it( 'returns flase when it does not remove the session from the storage', function(): void {

            $session = new Session( $this->sessionId, [], true, $this->now + 1, $this->now, $this->now );

            $found = $this->manager->destroy( $session );
            expect( $found )->toBeFalsy();
        } );


        it( 'invalidates the session in the transporter', function(): void {

            $session = new Session( $this->sessionId, [], true, $this->now + 1, $this->now, $this->now );

            $this->manager->destroy( $session );

            $sessionId = $this->idTransporter->get();
            expect( $sessionId )->toBeNull();
        } );

    } );


    describe( '#inactivate', function(): void {

        it( 'invalidates the session in the transporter', function(): void {

            $session = new Session( $this->sessionId, [], true, $this->now + 1, $this->now, $this->now );

            $this->manager->inactivate( $session );

            $sessionId = $this->idTransporter->get();
            expect( $sessionId )->toBeNull();
        } );


        it( 'sets the session as inactive', function(): void {

            $session = new Session( $this->sessionId, [], true, $this->now + 1, $this->now, $this->now );

            $newSession = $this->manager->inactivate( $session );

            expect( $newSession->active )->toBeFalsy();
        } );


        it( 'writes the session to the storage', function(): void {

            $session = new Session( $this->sessionId, [], true, $this->now + 1, $this->now, $this->now );

            $newSession = $this->manager->inactivate( $session );

            $readSession = $this->storage->read( $newSession->sid );

            expect( $readSession )->not->toBeNull();
            expect( $readSession->active )->toBeFalsy();
        } );

    } );


    describe( '#deleteExpired', function(): void {

        it( 'returns 0 when no session is expired', function(): void {

            $notExpiredSession = new Session( $this->sessionId, [], true, $this->now + 1, $this->now, $this->now ); // Not expired
            $this->storage->write( $notExpiredSession );

            $count = $this->manager->deleteExpired();
            expect( $count )->toBe( 0 );
        } );


        it( 'returns the expired delete count', function(): void {

            $notExpiredSession = new Session( $this->sessionId, [], true, $this->now + 1, $this->now, $this->now );
            $this->storage->write( $notExpiredSession );

            $expiredSession1 = new Session( 's100', [], true, $this->now, $this->now, $this->now );
            $this->storage->write( $expiredSession1 );

            $expiredSession2 = new Session( 's101', [], true, $this->now - 1, $this->now, $this->now );
            $this->storage->write( $expiredSession2 );

            $count = $this->manager->deleteExpired();
            expect( $count )->toBe( 2 );
        } );

    } );



    describe( '#inactivateExpired', function(): void {

        it( 'returns 0 when no session is expired', function(): void {

            $notExpiredSession = new Session( $this->sessionId, [], true, $this->now + 1, $this->now, $this->now ); // Not expired
            $this->storage->write( $notExpiredSession );

            $count = $this->manager->inactivateExpired();
            expect( $count )->toBe( 0 );
        } );


        it( 'returns the expired delete count', function(): void {

            $notExpiredSession = new Session( $this->sessionId, [], true, $this->now + 1, $this->now, $this->now );
            $this->storage->write( $notExpiredSession );

            $expiredSession1 = new Session( 's100', [], true, $this->now, $this->now, $this->now );
            $this->storage->write( $expiredSession1 );

            $expiredSession2 = new Session( 's101', [], true, $this->now - 1, $this->now, $this->now );
            $this->storage->write( $expiredSession2 );

            $count = $this->manager->inactivateExpired();
            expect( $count )->toBe( 2 );
        } );

    } );

} );