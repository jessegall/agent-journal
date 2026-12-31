<?php

declare(strict_types=1);

namespace App\Engine\Shell\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Whose turn a process takes in the line: what a person started by hand goes before what agents and the clock started.
 */
enum LineTurn
{
    use ComparesSelf;

    case Person;
    case Agents;
}
