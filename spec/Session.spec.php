<?php
use Kahlan\Plugin\Double;
use phputil\session\InMemoryStorage;
use phputil\session\Session;

function createTransport() {
    return Double::instance( [ 'implements' => 'phputil\session\Transport' ] );
}

function createStorage() {
    return new InMemoryStorage();
}

function createIdGenerator() {
    return Double::instance( [ 'implements' => 'phputil\session\IdGenerator' ] );
}

function sessionWithDoubles() {
    $transport = createTransport();
    $storage = createStorage();
    $idGenerator = createIdGenerator();
    $session = new Session( $transport, $storage, $idGenerator );
    return [ $session, $transport, $storage, $idGenerator ];
}


describe( 'Session', function() {

    it( 'provides a method to get the session id generator', function() {
        [ $session, , , $idGenerator ] = sessionWithDoubles();
        $result = $session->getIdGenerator();
        expect( $result )->toBe( $idGenerator );
    } );


    it( 'assumes a default session id generator', function() {
        $session = new Session( createTransport(), createStorage() );
        $result = $session->getIdGenerator();
        expect( $result )->not->toBeNull();
    } );


    it( 'provides a method to get the transport', function() {
        [ $session, $transport ] = sessionWithDoubles();
        $result = $session->getTransport();
        expect( $result )->toBe( $transport );
    } );


    it( 'provides a method to get the storage', function() {
        [ $session, , $storage ] = sessionWithDoubles();
        $result = $session->getStorage();
        expect( $result )->toBe( $storage );
    } );

    it( 'can remove the current session', function() {
        [ $session, , , $idGenerator ] = sessionWithDoubles();

        allow( $idGenerator )->toReceive( 'generate' )->andReturn( '123' );

        $session->create();
        $id = $session->getCurrentId();
        $session->remove();
        expect( $session->getStorage()->existSession( $id ) )->toBeFalsy();
    } );



    describe( '#load', function() {

        it( 'returns null when the transport cannot find the session id', function() {

            [ $session, $transport, $storage ] = sessionWithDoubles();

            allow( $transport )->toReceive( 'getSessionId' )->andReturn( null );

            $session = new Session( $transport, $storage );
            $id = $session->load()
                ->getCurrentId();

            expect( $id )->toBeNull();
        } );



        it( 'returns a new session id when true is given and the transport cannot find the session id', function() {

            [ $session, $transport, $storage, $idGenerator ] = sessionWithDoubles();

            $sessionId = null; // Cannot find it
            allow( $transport )->toReceive( 'getSessionId' )->andReturn( $sessionId );

            $newId = '123456';
            allow( $idGenerator )->toReceive( 'generate' )->andReturn( $newId );


            $id = $session->load( true )
                ->getCurrentId();

            expect( $id )->toEqual( $newId );
        } );


        it( 'returns the existing session id when receives true but the transport can find the session id', function() {

            [ $session, $transport, $storage ] = sessionWithDoubles();

            $sessionId = '123456';
            allow( $transport )->toReceive( 'getSessionId' )->andReturn( $sessionId );

            $id = $session->load( true )
                ->getCurrentId();

            expect( $id )->toEqual( $sessionId );

        } );

    } );


    it( 'is able to set and get an item', function() {
        [ $session, , , $idGenerator ] = sessionWithDoubles();

        allow( $idGenerator )->toReceive( 'generate' )->andReturn( '123' );

        $session->setItem( 'foo', 'bar' );
        $value = $session->getItem( 'foo' );
        expect( $value )->toEqual( 'bar' );
    } );


    it( 'can remove an item', function() {
        [ $session, , , $idGenerator ] = sessionWithDoubles();

        allow( $idGenerator )->toReceive( 'generate' )->andReturn( '123' );

        $session->setItem( 'foo', 'bar' );
        $ok = $session->removeItem( 'foo' );
        expect( $ok )->toBeTruthy();
    } );


    it( 'can get and set all the items at once', function() {
        [ $session, , , $idGenerator ] = sessionWithDoubles();

        allow( $idGenerator )->toReceive( 'generate' )->andReturn( '123' );

        $values = [ 'foo' => 'bar', 'one' => 1 ];
        $session->setItems( $values );
        $result = $session->getItems();
        expect( $result )->toEqual( $values );
    } );


    it( 'can clear all the items', function() {
        [ $session, , , $idGenerator ] = sessionWithDoubles();

        allow( $idGenerator )->toReceive( 'generate' )->andReturn( '123' );

        $session->setItem( 'foo', 'bar' )
            ->setItem( 'one', 1 );

        $ok = $session->clearItems();
        expect( $ok )->toBeTruthy();

        expect( $session->getItem( 'foo' ) )->toBeNull();
        expect( $session->getItem( 'one' ) )->toBeNull();
    } );



    it( 'can copy items from another session', function() {
        $transport = createTransport();
        $storage = createStorage();

        $session1 = new Session( $transport, $storage );

        $session1
            ->setItem( 'foo', 'bar' )
            ->setItem( 'one', 1 );

        $fromId = $session1->getCurrentId();

        $session2 = new Session( $transport, $storage );
        $session2->create();
        $toId = $session2->getCurrentId();

        $session2->copyItems( $fromId );

        expect( $session2->getItem( 'foo' ) )->toBe( 'bar' );
        expect( $session2->getItem( 'one' ) )->toBe( 1 );
    } );



    it( 'can get the creation time', function() {
        [ $session, , , $idGenerator ] = sessionWithDoubles();

        allow( $idGenerator )->toReceive( 'generate' )->andReturn( '123' );

        $time = $session->getCreationTime();
        expect( $time )->not->toBe( 0 );
    } );

    describe( '#setItem', function() {

        it( 'changes the update time', function() {

            [ $session, , $storage, $idGenerator ] = sessionWithDoubles();

            allow( $idGenerator )->toReceive( 'generate' )->andReturn( '123' );

            $update = $session->getUpdateTime();
            $session->setItem( 'foo', 'bar' );
            $newUpdate = $session->getUpdateTime();

            expect( $update <= $newUpdate )->toBeTruthy();
        } );

    } );

} );
