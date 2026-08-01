<?php
declare(strict_types=1);

namespace phputil\session;

/**
 * Cleaning for expired sessions.
 *
 * @author Thiago Delgado Pinto
 */
enum Cleaning: int {

    case NONE = 1;
    case DELETE = 2;
    case INACTIVATE = 3;
}