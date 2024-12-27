<?php
use phputil\session\DefaultIdGenerator;

describe( 'DefaultIdGenerator', function() {

    it( 'generates with the given even size', function() {
        $gen = new DefaultIdGenerator( 2 );
        $result = $gen->generate();
        expect( $result )->toHaveLength( 2 );
    } );

    it( 'generates with the given odd size', function() {
        $gen = new DefaultIdGenerator( 1 );
        $result = $gen->generate();
        expect( $result )->toHaveLength( 1 );
    } );

    it( 'generates with a default size', function() {
        $gen = new DefaultIdGenerator();
        $result = $gen->generate();
        expect( $result )->not->toHaveLength( 0 );
    } );

    it( 'generates at least a one-length id', function() {
        $gen = new DefaultIdGenerator( 0 );
        $result = $gen->generate();
        expect( $result )->toHaveLength( 1 );
    } );

} );