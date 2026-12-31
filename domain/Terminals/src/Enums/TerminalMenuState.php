<?php

declare(strict_types=1);

namespace Domain\Terminals\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How far the journal is with a menu it did not know.
 */
enum TerminalMenuState: string
{
    use ComparesSelf;

    /**
     * A disposable agent is asked which line to take.
     */
    case Asked = 'asked';

    /**
     * A line was chosen, and no terminal reported yet that it helped.
     */
    case Chosen = 'chosen';

    /**
     * The chosen line made the menu go away, so it is taken again for the same menu.
     */
    case Solved = 'solved';

    /**
     * Only a person answers it.
     */
    case Person = 'person';
}
