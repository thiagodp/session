<?php
use phputil\session\DefaultSessionIdGenerator;

describe( 'DefaultSessionIdGenerator', function() {

    it( 'generates with the given even size', function() {
        $gen = new DefaultSessionIdGenerator( 2 );
        $result = $gen->generate();
        expect( $result )->toHaveLength( 2 );
    } );

    it( 'generates with the given odd size', function() {
        $gen = new DefaultSessionIdGenerator( 1 );
        $result = $gen->generate();
        expect( $result )->toHaveLength( 1 );
    } );

    it( 'generates with a default size', function() {
        $gen = new DefaultSessionIdGenerator();
        $result = $gen->generate();
        expect( $result )->not->toHaveLength( 0 );
    } );

    it( 'generates at least a one-length id', function() {
        $gen = new DefaultSessionIdGenerator( 0 );
        $result = $gen->generate();
        expect( $result )->toHaveLength( 1 );
    } );

} );