<?php
declare( strict_types=1 );

namespace phputil\session;

use function Kahlan\{describe, it, expect};

/** @author Thiago Delgado Pinto */
describe( FrozenClock::class, function(): void {

    it( 'returns the given timestamp', function(): void {
        $clock = new FrozenClock( 123 );
        expect( $clock->now() )->toEqual( 123 );
    } );

} );