<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Enums;

/**
 * What became of a turn request at admission: admitted to run now, waiting behind the session's live turn, or closed,
 * because it already ran or its session takes no turn.
 *
 * @deprecated
 */
enum TurnAdmission: string
{
    case Admitted = 'admitted';
    case Busy = 'busy';
    case Closed = 'closed';
}
