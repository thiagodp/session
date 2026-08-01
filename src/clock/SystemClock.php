<?php
declare(strict_types=1);

namespace phputil\session;

use \Override;

/**
 * System clock
 *
 * @author Thiago Delgado Pinto
 */
class SystemClock implements Clock {

    #[Override]
    public function now(): int {
        return \time();
    }

}
