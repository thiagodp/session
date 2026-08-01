<?php
declare(strict_types=1);

namespace phputil\session;

use \Override;

/**
 * Frozen clock
 *
 * @author Thiago Delgado Pinto
 */
class FrozenClock implements Clock {

    public function __construct( public int $timestamp ) {}

    #[Override]
    public function now(): int {
        return $this->timestamp;
    }

}
