<?php

declare(strict_types=1);

namespace Domain\Machines\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What became of a machine's request for a line.
 */
enum EnrollOutcome: string
{
    use ComparesSelf;

    case Taken = 'taken';
    case LineTaken = 'line_taken';
    case NoLine = 'no_line';
}
