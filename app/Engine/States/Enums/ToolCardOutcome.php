<?php

declare(strict_types=1);

namespace App\Engine\States\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How the card of an actor did at one tool, beside the answer of its states.
 */
enum ToolCardOutcome: string
{
    use ComparesSelf;

    case Same = 'same';

    case Different = 'different';

    case LeftToStates = 'left_to_states';

    case NotReady = 'not_ready';
}
