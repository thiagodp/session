<?php
use phputil\session\{PDOStorage, MySQLSchema, StorageException};
use const phputil\session\NEVER_EXPIRES;

const PDO_OPTIONS = [
    // Throw exceptions in case of error
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,

    // Avoid retrieving columns by the numeric index
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

    // Avoid rowCount() to return 0 (zero) for UPDATEs with the same data
    PDO::MYSQL_ATTR_FOUND_ROWS => true,

    // Reuse the same connection
    PDO::ATTR_PERSISTENT => true
];

function createPDO( $dbname = 'testdb', $user = 'root', $pass = '' ) {
    return new PDO( "mysql:dbname=$dbname;host=localhost;charset=utf8",
        $user, $pass, PDO_OPTIONS );
}

describe( 'PDOStorage', function() {

    $this->pdo = null;
    $this->storage = null;

    beforeAll( function() {

        $dbname = '__testdb__';

        $script = <<<SQL
            DROP DATABASE IF EXISTS $dbname;
            CREATE DATABASE $dbname DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
            USE $dbname;
        SQL;

        $fileName = getcwd() . '/' . $dbname . '.sql';
        $user = getenv( 'DB_USER' ) ?: 'root';
        $pass = getenv( 'DB_PASS' ) ?: '';

        file_put_contents( $fileName, $script );
        $command = "mysql -u $user --password=\"$pass\" < $fileName";
        echo 'COMMAND: ', $command, PHP_EOL;
        exec( $command );

        $this->pdo = createPDO( $dbname, $user, $pass );
        $this->storage = new PDOStorage( $this->pdo, new MySQLSchema() );
    } );

    describe( 'session', function() {

        it( 'can check if the session exists', function() {
            $sessionId = '001';
            $exists = $this->storage->hasSession( $sessionId );
            expect( $exists )->toBeFalsy();

            $this->storage->createSession( $sessionId, 1, 2 );
            $exists = $this->storage->hasSession( $sessionId );
            expect( $exists )->toBeTruthy();

            $this->storage->removeSession( $sessionId );
            $exists = $this->storage->hasSession( $sessionId );
            expect( $exists )->toBeFalsy();
        } );

        it( 'throws an exception when trying to create two sessions with the same id', function() {
            $sessionId = '002';
            $this->storage->createSession( $sessionId );
            expect( function() use ( $sessionId ) {
                $this->storage->createSession( $sessionId );
            } )->toThrow();
            $this->storage->removeSession( $sessionId );
        } );
    } );


    describe( 'items', function() {

        it( 'can set and get an item', function() {
            $sessionId = '999';
            $this->storage->createSession( $sessionId );
            $this->storage->setItem( $sessionId, 'name', 'Alice' );
            $value = $this->storage->getItem( $sessionId, 'name' );
            expect( $value )->toBe( 'Alice' );
            $this->storage->removeSession( $sessionId );
        } );


        it( 'can remove an item', function() {
            $sessionId = '998';
            $this->storage->createSession( $sessionId );
            $this->storage->setItem( $sessionId, 'name', 'Alice' );
            $value = $this->storage->getItem( $sessionId, 'name' );
            expect( $value )->toBe( 'Alice' );

            $ok = $this->storage->removeItem( $sessionId, 'name' );
            expect( $ok )->toBeTruthy();

            $value = $this->storage->getItem( $sessionId, 'name' );
            expect( $value )->toBeNull();

            $this->storage->removeSession( $sessionId );
        } );


        it( 'can set more than one item at once', function() {
            $sessionId = '997';
            $this->storage->createSession( $sessionId );

            $items = [ 'name' => 'Alice', 'address' => '21 Baker Street' ];
            $this->storage->setItems( $sessionId, $items );

            $values = $this->storage->getItems( $sessionId );
            expect( $values )->toEqual( $items );

            $this->storage->removeSession( $sessionId );
        } );


        it( 'throws an exception when setting an item for a non existing session', function() {
            $sessionId = '996';
            $items = [ 'name' => 'Alice', 'address' => '21 Baker Street' ];
            expect( function() use ( $sessionId, $items ) {
                $this->storage->setItems( $sessionId, $items );
            } )->toThrow();
        } );

        it( 'can clear items at once', function() {
            $sessionId = '995';
            $this->storage->createSession( $sessionId );

            $items = [ 'name' => 'Alice', 'address' => '21 Baker Street' ];
            $this->storage->setItems( $sessionId, $items );

            $values = $this->storage->getItems( $sessionId );
            expect( $values )->toEqual( $items );

            $this->storage->clearItems( $sessionId );
            $values = $this->storage->getItems( $sessionId );
            expect( $values )->toEqual( [] );

            $this->storage->removeSession( $sessionId );
        } );

        it( 'can copy items from other session', function() {
            $sessionId = '994';
            $this->storage->createSession( $sessionId );

            $items = [ 'name' => 'Alice', 'address' => '21 Baker Street' ];
            $this->storage->setItems( $sessionId, $items );

            $otherSessionId = '993';
            $this->storage->createSession( $otherSessionId );
            $this->storage->copyItems( $sessionId, $otherSessionId );

            $values = $this->storage->getItems( $otherSessionId );
            expect( $values )->toEqual( $items );

            $this->storage->removeSession( $otherSessionId );
            $this->storage->removeSession( $sessionId );
        } );

    } );

    describe( 'metadata', function() {

        it( 'can get the metadata', function() {
            $this->storage->createSession( '123', 1, 2 );
            $creationTime = $this->storage->getCreationTime( '123' );
            $updateTime = $this->storage->getUpdateTime( '123' );
            $expirationTime = $this->storage->getExpirationTime( '123' );
            $this->storage->removeSession( '123' );
            expect( $creationTime )->toBe( 1 );
            expect( $updateTime )->toBe( 1 );
            expect( $expirationTime )->toBe( 2 );
        } );

    } );

    describe( 'expiration', function() {

        it( 'can check if it is expired', function() {
            $this->storage->createSession( '987', 1, 1 );

            $expired = $this->storage->isExpired( '987', 0 );
            expect( $expired )->toBeFalsy();

            $expired = $this->storage->isExpired( '987', 1 );
            expect( $expired )->toBeTruthy();

            $this->storage->removeSession( '987' );
        } );


        it( 'can use the current time to determine if a session is expired', function() {
            $time = time();
            $this->storage->createSession( '987', 1, $time );

            $expired = $this->storage->isExpired( '987' );
            expect( $expired )->toBeTruthy();

            $this->storage->removeSession( '987' );
        } );


        it( 'can determine that a session never expires', function() {
            $this->storage->createSession( '987', 1, NEVER_EXPIRES );

            $expired = $this->storage->isExpired( '987' );
            expect( $expired )->toBeFalsy();

            $this->storage->removeSession( '987' );
        } );

        it( 'can postpone an expiration', function() {
            $this->storage->createSession( '777', 1, 1 );
            $this->storage->postponeExpirationTime( '777', 1 ); // now it's 2

            $expired = $this->storage->isExpired( '777', 1 );
            expect( $expired )->toBeFalsy();

            $expired = $this->storage->isExpired( '777', 2 );
            expect( $expired )->toBeTruthy();
        } );


        it( 'can remove all expired sessions', function() {

            $this->storage->removeAllSessions();

            $time = time();
            $this->storage->createSession( '300', 1, $time - 1 );   // expired
            $this->storage->createSession( '301', 1, $time );       // expired
            $this->storage->createSession( '302', 1, $time + 1 );   // good

            $count = $this->storage->sessionCount();
            expect( $count >= 3 )->toBeTruthy();

            $count = $this->storage->removeAllExpiredSessions( $time );
            expect( $count )->toBe( 2 );

            $this->storage->removeSession( '302' );
        } );
    } );


    describe( 'internal', function() {

        it( 'can retrieve the last insert id', function() {
            $this->storage->createSession( '123' );
            $id = $this->storage->lastInsertId();
            expect( $id )->not->toBeNull();
            $this->storage->removeSession( '123' );
        } );

        describe( 'sidToId', function() {

            it( 'returns null when the id is not found', function() {
                $id = $this->storage->sidToId( 'NOT_EXISTS' );
                expect( $id )->toBeNull();
            } );

            it( 'can find an existing sid', function() {
                $this->storage->createSession( '123' );
                $id = $this->storage->sidToId( '123' );
                expect( $id )->not->toBeNull();
                $this->storage->removeSession( '123' );
            } );

        } );

    } );

} );