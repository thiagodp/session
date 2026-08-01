<?php
declare( strict_types=1 );

namespace phputil\session;

use function Kahlan\{describe, it, expect};

/** @author Thiago Delgado Pinto */
describe( SystemClock::class, function(): void {

    it( 'returns the current timestamp', function(): void {
        $clock = new SystemClock();
        expect( $clock->now() )->toEqual( \time() );
    } );

} );