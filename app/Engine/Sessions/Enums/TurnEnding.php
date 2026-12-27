<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How a turn came to its end when nothing failed.
 */
enum TurnEnding: string
{
    use ComparesSelf;

    /**
     * The driver ended it, or somebody stopped it.
     */
    case Finished = 'finished';

    /**
     * The new image could not start the conversation, and nobody stopped the turn meanwhile.
     */
    case RefusedByImage = 'refused_by_image';
}
