<?php
declare( strict_types=1 );

namespace phputil\session;

use function Kahlan\{describe, it, expect};

/** @author Thiago Delgado Pinto */
describe( SecureIdGenerator::class, function(): void {

    it( 'generates an id with the default size', function() {
        $gen = new SecureIdGenerator();
        $result = $gen->generate();
        expect( $result  )->toHaveLength( IdGenerator::DEFAULT_ID_LENGTH );
    } );

    it( 'accepts the id length in the constructor', function() {
        $gen = new SecureIdGenerator( IdGenerator::MINIMUM_ID_LENGTH );
        $result = $gen->generate();
        expect( $result  )->toHaveLength( IdGenerator::MINIMUM_ID_LENGTH );
    } );

    it( 'throws an exception when the number of bytes in the constructor is below the minimum', function() {
        expect( function() {
            new SecureIdGenerator( IdGenerator::MINIMUM_ID_LENGTH - 1 );
        } )->toThrow();
    } );

} );