<?php

declare(strict_types=1);

namespace Domain\Tasks\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How work on an open task begins: the journal starts it as its holder's next one, or somebody chooses to start it.
 */
enum TaskStart: string
{
    use ComparesSelf;
    case ByItself = 'by-itself';
    case ByChoice = 'by-choice';
}
