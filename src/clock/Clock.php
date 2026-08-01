<?php
declare(strict_types=1);

namespace phputil\session;

/**
 * Clock abstraction to get the UNIX-style, current timestamp.
 *
 * @author Thiago Delgado Pinto
 */
interface Clock {

    public function now(): int;

}