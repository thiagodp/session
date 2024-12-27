<?php
use Kahlan\Plugin\Double;
use phputil\session\Session;
use phputil\session\SessionContent;

function createTransport() {
    return Double::instance( [ 'implements' => 'phputil\session\Transport' ] );
}

function createStorage() {
    return Double::instance( [ 'implements' => 'phputil\session\Storage' ] );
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
        $transport = createTransport();
        $storage = createStorage();
        $idGenerator = createIdGenerator();

        $session = new Session( $transport, $storage, $idGenerator );
        $result = $session->getIdGenerator();
        expect( $result )->toBe( $idGenerator );
    } );


    it( 'assumes a default session id generator', function() {
        $transport = createTransport();
        $storage = createStorage();

        $session = new Session( $transport, $storage );
        $result = $session->getIdGenerator();
        expect( $result )->not->toBeNull();
    } );


    it( 'provides a method to get the transport', function() {
        $transport = createTransport();
        $storage = createStorage();
        $session = new Session( $transport, $storage );
        $result = $session->getTransport();
        expect( $result )->toBe( $transport );
    } );


    it( 'provides a method to get the storage', function() {
        $transport = createTransport();
        $storage = createStorage();
        $session = new Session( $transport, $storage );
        $result = $session->getStorage();
        expect( $result )->toBe( $storage );
    } );



    describe( '#load', function() {

        it( 'returns null when the transport cannot find the session id', function() {

            $transport = createTransport();
            $storage = createStorage();

            allow( $transport )->toReceive( 'getSessionId' )->andReturn( null );

            $session = new Session( $transport, $storage );
            $result = $session->load();

            expect( $result )->toBeNull();
        } );


        it( 'returns the session content when the transport can find the session id', function() {

            $transport = createTransport();
            $storage = createStorage();

            $sessionId = '123456';
            allow( $transport )->toReceive( 'getSessionId' )->andReturn( $sessionId );

            $sessionContent = new SessionContent( $sessionId, [] );
            allow( $storage )->toReceive( 'load' )
                ->with( $sessionId )
                ->andReturn( $sessionContent );

            $session = new Session( $transport, $storage );
            $result = $session->load();

            expect( $result )->toBe( $sessionContent );
        } );


        it( 'returns a new session content when true is given and the transport cannot find the session id', function() {

            $transport = createTransport();
            $storage = createStorage();
            // $idGenerator = createIdGenerator();

            $sessionId = '123456';
            allow( $transport )->toReceive( 'getSessionId' )->andReturn( $sessionId );

            $sessionContent = new SessionContent( $sessionId, [] );
            allow( $storage )->toReceive( 'load' )
                ->with( $sessionId )
                ->andReturn( $sessionContent );

            $session = new Session( $transport, $storage );
            $result = $session->load( true );
            expect( $result )->not->toBeNull();
        } );


        it( 'returns the session content when receives true but the transport can find the session id', function() {

            $transport = createTransport();
            $storage = createStorage();

            $sessionId = '123456';
            allow( $transport )->toReceive( 'getSessionId' )->andReturn( $sessionId );

            $sessionContent = new SessionContent( $sessionId, [] );
            allow( $storage )->toReceive( 'load' )
                ->with( $sessionId )
                ->andReturn( $sessionContent );

            $session = new Session( $transport, $storage );
            $result = $session->load( true );

            expect( $result )->toBe( $sessionContent );
        } );

    } );


    it( 'is able to set and get an item', function() {
        [ $session, $transport, $storage, $idGenerator ] = sessionWithDoubles();

        allow( $idGenerator )->toReceive( 'generate' )->andReturn( '123' );

        $session->setItem( 'foo', 'bar' );
        $value = $session->getItem( 'foo' );
        expect( $value )->toEqual( 'bar' );
    } );


    describe( '#setItem', function() {

        it( 'changes the update time', function() {

            [ $session, $transport, $storage, $idGenerator ] = sessionWithDoubles();

            allow( $idGenerator )->toReceive( 'generate' )->andReturn( '123' );

            $update = $session->lastUpdate();
            $session->setItem( 'foo', 'bar' );
            $newUpdate = $session->lastUpdate();

            expect( $update <= $newUpdate )->toBeTruthy();
        } );

    } );

} );

?>