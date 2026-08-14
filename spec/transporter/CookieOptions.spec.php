<?php
declare( strict_types=1 );

namespace phputil\session;

use function Kahlan\{describe, it, expect};

/** @author Thiago Delgado Pinto */
describe( CookieOptions::class, function(): void {

    it( 'has httpOnly true by default', function(): void {
        $options = new CookieOptions();
        expect( $options->httpOnly )->toBeTruthy();
    } );


    it( 'has secure false by default', function(): void {
        $options = new CookieOptions();
        expect( $options->secure )->toBeFalsy();
    } );


    it( 'has sameSite "Lax" by default', function(): void {
        $options = new CookieOptions();
        expect( $options->sameSite )->toEqual( 'Lax' );
    } );


    it( 'has builder-style methods', function(): void {

        $options = CookieOptions::create()
            ->withDomain( 'foo.com' )
            ->withPath( '/admin' )
            ->withExpire( 10 )
            ->withHttpOnly( false )
            ->withSameSite( 'Strict' )
            ->withSecure( true )
            ;

        expect( $options->domain )->toEqual( 'foo.com' );
        expect( $options->path )->toEqual( '/admin' );
        expect( $options->expire )->toEqual( 10 );
        expect( $options->httpOnly )->toEqual( false );
        expect( $options->sameSite )->toEqual( 'Strict' );
        expect( $options->secure )->toEqual( true );
    } );


    it( 'is convertible to an array with lowercased keys', function(): void {

        $arr = CookieOptions::create()
            ->withDomain( 'foo.com' )
            ->withPath( '/admin' )
            ->withExpire( 10 )
            ->withHttpOnly( false )
            ->withSameSite( 'Strict' )
            ->withSecure( true )
            ->toArray()
            ;

        expect( $arr['domain'] )->toEqual( 'foo.com' );
        expect( $arr['path'] )->toEqual( '/admin' );
        expect( $arr['expire'] )->toEqual( 10 );
        expect( $arr['httponly'] )->toEqual( false );
        expect( $arr['samesite'] )->toEqual( 'Strict' );
        expect( $arr['secure'] )->toEqual( true );
    } );


    it( 'is convertible to Set-Cookie string', function(): void {

        $s = CookieOptions::create()
            ->withDomain( 'foo.com' )
            ->withPath( '/admin' )
            ->withExpire( 10 )
            ->withSameSite( 'Strict' )
            ->withHttpOnly( true )
            ->withSecure( true )
            ->toString()
            ;

        expect( $s )->toEqual(
            'Domain=foo.com; Path=/admin; Max-Age=10; SameSite=Strict; HttpOnly; Secure'
        );
    } );


    it( 'is clonable', function() {

        $options = CookieOptions::create()
            ->withDomain( 'foo.com' )
            ->withPath( '/admin' )
            ->withExpire( 10 )
            ->withSameSite( 'Strict' )
            ->withHttpOnly( true )
            ->withSecure( true );

        $clone = $options->clone();

        expect( $options->toArray( false ) )->toEqual( $clone->toArray( false ) );
    } );


} );