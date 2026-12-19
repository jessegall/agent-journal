<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What became of a prompt handed to a program.
 */
enum PromptOutcome
{
    use ComparesSelf;

    /**
     * The program has the whole prompt.
     */
    case Taken;

    /**
     * The program refused the prompt.
     */
    case Refused;

    /**
     * The program ended before it reported whether it has the prompt.
     */
    case Unknown;
}
