<?php
declare( strict_types=1 );

namespace phputil\session;

use function Kahlan\{describe, it, expect};

/** @author Thiago Delgado Pinto */
describe( CookieBasedIdTransporter::class, function(): void {

    describe( '#needsPublishingOnEverySessionDataUpdate', function(): void {

        it( 'is always false', function(): void {
            $transporter = new CookieBasedIdTransporter();
            expect( $transporter->needsPublishingOnEverySessionDataUpdate() )->toBeFalsy();
        } );

    } );


    describe( '#isUsingHttps', function(): void {

        it( 'returns false during tests', function(): void {
            $transporter = new CookieBasedIdTransporter();
            expect( $transporter->isUsingHttps() )->toBeFalsy();
        } );

        it( 'returns true if the $_SERVER has HTTPS enabled', function(): void {

            // Save the old value
            $oldValue = $_SERVER['HTTPS'] ?? null;

            $_SERVER['HTTPS'] = 'on';
            $transporter = new CookieBasedIdTransporter();
            expect( $transporter->isUsingHttps() )->toBeTruthy();

            // Reestablishes the old value
            if ( $oldValue === null ) {
                unset( $_SERVER['HTTPS'] );
            } else {
                $_SERVER['HTTPS'] = $oldValue;
            }
        } );

    } );



    describe( '#detectHttps', function(): void {

        it( 'returns false during tests', function(): void {
            $transporter = new CookieBasedIdTransporter();
            expect( $transporter->detectHttps() )->toBeFalsy();
        } );


        it( 'uses the given detection function if provided during construction', function(): void {
            $transporter = new CookieBasedIdTransporter( 'sid', fn(): bool => true );
            expect( $transporter->detectHttps() )->toBeTruthy();
        } );

    } );



    describe( '#get', function(): void {

        it( 'returns null during tests', function(): void {
            $transporter = new CookieBasedIdTransporter();
            expect( $transporter->get() )->toBeNull();
        } );

        it( 'returns the cookie value if the $_COOKIE exists', function(): void {

            $cookieName = 'sid';

            // Save the old value
            $oldValue = $_COOKIE[ $cookieName ] ?? null;

            $_COOKIE[ $cookieName ] = 'abc123';
            $transporter = new CookieBasedIdTransporter( $cookieName );
            expect( $transporter->get() )->toEqual( 'abc123' );

            // Reestablishes the old value
            if ( $oldValue === null ) {
                unset( $_COOKIE[ $cookieName ] );
            } else {
                $_COOKIE[ $cookieName ] = $oldValue;
            }
        } );

    } );



    describe( '#publish', function(): void {

        it( 'can set the cookie', function(): void {

            // Patching
            allow('setcookie')->toBeCalled()->andReturn( true );

            $cookieName = 'sid';
            $transporter = new CookieBasedIdTransporter( $cookieName );

            expect( function() use ($transporter): void {
                $transporter->publish( 'abc123' );
            } )->not->toThrow();
        } );


        it( 'throws then the cookie is not set', function(): void {

            // Patching
            allow('setcookie')->toBeCalled()->andReturn( false );

            $cookieName = 'sid';
            $transporter = new CookieBasedIdTransporter( $cookieName );

            expect( function() use ($transporter): void {
                $transporter->publish( 'abc123' );
            } )->toThrowAnExceptionWithClassName( IdTransportException::class );
        } );

    } );



    describe( '#invalidate', function(): void {

        it( 'can set the cookie', function(): void {

            // Patching
            allow('setcookie')->toBeCalled()->andReturn( true );

            $cookieName = 'sid';
            $transporter = new CookieBasedIdTransporter( $cookieName );

            expect( function() use ($transporter): void {
                $transporter->invalidate( 'abc123' );
            } )->not->toThrow();
        } );


        it( 'throws then the cookie is not set', function(): void {

            // Patching
            allow('setcookie')->toBeCalled()->andReturn( false );

            $cookieName = 'sid';
            $transporter = new CookieBasedIdTransporter( $cookieName );

            expect( function() use ($transporter): void {
                $transporter->invalidate( 'abc123' );
            } )->toThrowAnExceptionWithClassName( IdTransportException::class );
        } );

    } );
} );