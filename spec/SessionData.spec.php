<?php
declare( strict_types=1 );

namespace phputil\session;

use function Kahlan\{describe, it, expect};

/** @author Thiago Delgado Pinto */
describe( SessionData::class, function() {

    describe( 'isExpired', function() {

        it( 'returns false when the current time is the same as the expiration', function() {

            $now = time();
            $expiration = $now; // Same

            $s = new SessionData( [], $expiration );

            expect( $s->isExpired( $now ) )->toBeFalsy();
        } );


        it( 'returns false when the current time is before the expiration', function() {

            $now = time();
            $expiration = $now + 1; // sec

            $s = new SessionData( [], $expiration );

            expect( $s->isExpired( $now ) )->toBeFalsy();
        } );


        it( 'returns true when expiration before the current time', function() {

            $now = time();
            $expiration = $now - 1; // sec

            $s = new SessionData( [], $expiration );

            expect( $s->isExpired( $now ) )->toBeTruthy();
        } );

    } );



    describe( 'isGood', function() {

        it( 'returns true when it is active and not expired', function() {
            $now = time();
            $expiration = $now; // Same

            $s = new SessionData( [], $expiration );

            expect( $s->isGood( $now ) )->toBeTruthy();
        } );

        it( 'returns false when it is not active', function() {
            $now = time();
            $expiration = $now; // Same

            $s = new SessionData( [], $expiration );
            $s->active = false;

            expect( $s->isGood( $now ) )->toBeFalsy();
        } );

        it( 'returns false when it is expired', function() {
            $now = time();
            $expiration = $now - 1; // sec

            $s = new SessionData( [], $expiration );

            expect( $s->isGood( $now ) )->toBeFalsy();
        } );

    } );


    describe( 'clone', function() {

        it( 'also clones the dates', function() {
            $s = new SessionData( [] );
            $cloned = $s->clone();

            expect( $cloned->expiration )->toEqual( $s->expiration );
            expect( $cloned->creation )->toEqual( $s->creation );
            expect( $cloned->update )->toEqual( $s->update );
        } );

    } );

} );