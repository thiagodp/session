<?php
declare( strict_types=1 );

namespace phputil\session;

use function Kahlan\{afterAll, afterEach, beforeEach, describe, it, expect};

/** @author Thiago Delgado Pinto */
describe( Session::class, function(): void {

    describe( '#isExpired', function(): void {

        it( 'returns true when expired', function(): void {
            $now = \time();
            $expiration = $now; // expired
            $s = new Session( '1', [], true, $expiration, $now, $now );
            $result = $s->isExpired( $now );
            expect( $result )->toBeTruthy();
        } );


        it( 'returns false when not expired', function(): void {
            $now = \time();
            $expiration = $now + 1; // 1 second later
            $s = new Session( '1', [], true, $expiration, $now, $now );
            $result = $s->isExpired( $now );
            expect( $result )->toBeFalsy();
        } );

    } );


    describe( '#isGood', function(): void {

        it( 'returns true when active and not expired', function(): void {
            $now = \time();
            $expiration = $now + 1; // 1 second later
            $s = new Session( '1', [], true, $expiration, $now, $now );
            $result = $s->isGood( $now );
            expect( $result )->toBeTruthy();
        } );


        it( 'returns false when active but expired', function(): void {
            $now = \time();
            $expiration = $now; // expired
            $s = new Session( '1', [], true, $expiration, $now, $now );
            $result = $s->isGood( $now );
            expect( $result )->toBeFalsy();
        } );


        it( 'returns false when not active, but not expired', function(): void {
            $now = \time();
            $expiration = $now + 1; // 1 second later
            $s = new Session( '1', [], false, $expiration, $now, $now );
            $result = $s->isGood( $now );
            expect( $result )->toBeFalsy();
        } );

    } );


    describe( '#secondsSinceUpdate', function(): void {

        it( 'returns 0 when equal to now', function(): void {
            $now = \time();
            $update = $now; // same
            $s = new Session( '1', [], true, $now, $now, $update );
            $result = $s->secondsSinceUpdate( $now );
            expect( $result )->toEqual( 0 );
        } );

        it( 'returns a positive number when before now', function(): void {
            $now = \time();
            $update = $now - 1; // 1 second ago
            $s = new Session( '1', [], true, $now, $now, $update );
            $result = $s->secondsSinceUpdate( $now );
            expect( $result )->toEqual( 1 );
        } );

    } );


    describe( '#minutesSinceUpdate', function(): void {

        it( 'returns 0 when equal to now', function(): void {
            $now = \time();
            $update = $now;
            $s = new Session( '1', [], true, $now, $now, $update );
            $result = $s->minutesSinceUpdate( $now );
            expect( $result )->toEqual( 0 );
        } );

        it( 'returns a positive number when before now', function(): void {
            $now = \time();
            $update = $now - 60; // exactly one minute ago
            $s = new Session( '1', [], true, $now, $now, $update );
            $result = $s->minutesSinceUpdate( $now );
            expect( $result )->toEqual( 1 );
        } );


        it( 'returns full minutes only', function(): void {

            $now = \time();

            $update = $now - 59; // 00:59
            $s = new Session( '1', [], true, $now, $now, $update );
            $result = $s->minutesSinceUpdate( $now );
            expect( $result )->toEqual( 0 );

            $update = $now - 61; // 01:01
            $s = new Session( '1', [], true, $now, $now, $update );
            $result = $s->minutesSinceUpdate( $now );
            expect( $result )->toEqual( 1 );

            $update = $now - 119; // 01:59
            $s = new Session( '1', [], true, $now, $now, $update );
            $result = $s->minutesSinceUpdate( $now );
            expect( $result )->toEqual( 1 );

            $update = $now - 120; // 02:00
            $s = new Session( '1', [], true, $now, $now, $update );
            $result = $s->minutesSinceUpdate( $now );
            expect( $result )->toEqual( 2 );
        } );

    } );


    describe( '#secondsToExpire', function(): void {

        it( 'returns 0 when equal to now', function(): void {
            $now = \time();
            $s = new Session( '1', [], true, $now, $now, $now );
            $result = $s->secondsToExpire( $now );
            expect( $result )->toEqual( 0 );
        } );

        it( 'returns a positive number when it is before now', function(): void {
            $now = \time();
            $expiration = $now - 60; // exactly one minute ago
            $s = new Session( '1', [], true, $expiration, $now, $now );
            $result = $s->secondsToExpire( $now );
            expect( $result )->toEqual( 60 );
        } );

    } );


    describe( '#minutesToExpire', function(): void {

        it( 'returns 0 when equal to now', function(): void {
            $now = \time();
            $s = new Session( '1', [], true, $now, $now, $now );
            $result = $s->minutesToExpire( $now );
            expect( $result )->toEqual( 0 );
        } );

        it( 'returns the number of minutes when it is before now', function(): void {
            $now = \time();
            $expiration = $now - 60; // exactly one minute ago
            $s = new Session( '1', [], true, $expiration, $now, $now );
            $result = $s->minutesToExpire( $now );
            expect( $result )->toEqual( 1 );
        } );

        it( 'returns full minutes only', function(): void {

            $now = \time();

            $expiration = $now - 59; // 00:59
            $s = new Session( '1', [], true, $expiration, $now, $now );
            $result = $s->minutesToExpire( $now );
            expect( $result )->toEqual( 0 );

            $expiration = $now - 61; // 01:01
            $s = new Session( '1', [], true, $expiration, $now, $now );
            $result = $s->minutesToExpire( $now );
            expect( $result )->toEqual( 1 );

            $expiration = $now - 119; // 01:59
            $s = new Session( '1', [], true, $expiration, $now, $now );
            $result = $s->minutesToExpire( $now );
            expect( $result )->toEqual( 1 );

            $expiration = $now - 120; // 02:00
            $s = new Session( '1', [], true, $expiration, $now, $now );
            $result = $s->minutesToExpire( $now );
            expect( $result )->toEqual( 2 );
        } );

    } );


    describe( '#getData', function(): void {

        it( 'returns null when the key is not found', function(): void {
            $now = \time();
            $s = new Session( '1', [], true, $now, $now, $now );
            $result = $s->getData( 'foo' );
            expect( $result )->toBeNull();
        } );

        it( 'returns the data when the key is found', function(): void {
            $now = \time();
            $s = new Session( '1', [ 'foo' => 'bar' ], true, $now, $now, $now );
            $result = $s->getData( 'foo' );
            expect( $result )->toEqual( 'bar' );
        } );

    } );


    describe( '#setData', function(): void {

        it( 'sets the key', function(): void {
            $now = \time();
            $s = new Session( '1', [], true, $now, $now, $now );

            $result = $s->getData( 'foo' );
            expect( $result )->toBeNull();

            $result = $s->setData( 'foo', 'bar' )->getData( 'foo' );

            expect( $result )->toEqual( 'bar' );
        } );

    } );


    describe( '#touch', function(): void {

        it( 'changes "update"', function(): void {
            $now = \time();
            $s = new Session( '1', [], true, $now, $now, $now );
            $s = $s->touch( $now - 1 );
            expect( $s->update )->toEqual( $now - 1 );
        } );

    } );


    describe( '#postpone', function(): void {

        it( 'changes "expiration"', function(): void {
            $now = \time();
            $s = new Session( '1', [], true, $now, $now, $now );

            $result = $s->postpone( 1 ); // expires one second later

            expect( $result->expiration )->toEqual( $now + 1 );
        } );

    } );


    describe( '#inactivate', function(): void {

        it( 'changes "active"', function(): void {
            $now = \time();
            $s = new Session( '1', [], true, $now, $now, $now );
            $s = $s->inactivate();

            expect( $s->active )->toBeFalsy();
        } );

    } );


    describe( '#toArray', function(): void {

        it( 'returns the session values as an array', function(): void {

            $now = \time();
            $s = new Session( '1', [], true, $now, $now, $now );

            $result = $s->toArray();

            expect( $result )->toEqual( [
                'sid' => $s->sid,
                'data' => $s->data,
                'active' => $s->active,
                'expiration' => $s->expiration,
                'creation' => $s->creation,
                'update' => $s->update,
            ] );
        } );

    } );


    describe( '#clone', function(): void {

        it( 'creates an exact copy', function(): void {

            $now = \time();
            $s = new Session( '1', [], true, $now, $now, $now );

            $result = $s->clone();

            expect( $result->toArray() )->toEqual( $s->toArray() );
        } );

    } );


    it( 'has builder-style setters', function(): void {

        $now = \time();

        $s = ( new Session( '1', [], true, $now, $now, $now ) )
            ->clone()
            ->withData( [ 'hello' => 'world' ] )
            ->withActive( false )
            ->withExpiration( $now + 1 )
            ->withUpdate( $now - 1 )
            ->withCreation( $now -2 )
            ;

        expect( $s->sid )->toEqual( '1' );
        expect( $s->data )->toEqual( [ 'hello' => 'world' ] );
        expect( $s->active )->toEqual( false );
        expect( $s->expiration )->toEqual( $now + 1 );
        expect( $s->update )->toEqual( $now - 1 );
        expect( $s->creation )->toEqual( $now - 2 );
    } );


} );