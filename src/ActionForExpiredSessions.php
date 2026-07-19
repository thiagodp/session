<?php
declare(strict_types=1);

namespace phputil\session;

enum ActionForExpiredSessions: int {
    case DO_NOTHING = 0;
    case INACTIVATE_ALL = 1;
    case DELETE_ALL = 2;
}
