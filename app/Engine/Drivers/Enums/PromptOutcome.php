<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What became of a prompt handed to a driver.
 */
enum PromptOutcome
{
    use ComparesSelf;

    /**
     * The driver has the whole prompt.
     */
    case Taken;

    /**
     * The driver refused the prompt.
     */
    case Refused;

    /**
     * The driver ended before it reported whether it has the prompt.
     */
    case Unknown;
}
