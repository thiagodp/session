<?php
declare( strict_types=1 );

namespace phputil\session;

use function Kahlan\{describe, it, expect};

/** @author Thiago Delgado Pinto */
describe( SecureSessionIdGenerator::class, function(): void {

    it( 'generates an id with the default size', function() {
        $gen = new SecureSessionIdGenerator();
        $result = $gen->generate();
        expect( $result  )->toHaveLength( SessionIdGenerator::DEFAULT_ID_LENGTH );
    } );

    it( 'accepts the id length in the constructor', function() {
        $gen = new SecureSessionIdGenerator( SessionIdGenerator::MINIMUM_ID_LENGTH );
        $result = $gen->generate();
        expect( $result  )->toHaveLength( SessionIdGenerator::MINIMUM_ID_LENGTH );
    } );

    it( 'throws an exception when the number of bytes in the constructor is below the minimum', function() {
        expect( function() {
            new SecureSessionIdGenerator( SessionIdGenerator::MINIMUM_ID_LENGTH - 1 );
        } )->toThrow();
    } );

} );