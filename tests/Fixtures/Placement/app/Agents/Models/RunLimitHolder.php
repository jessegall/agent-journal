<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Agents\Casts\TrimmedCast;
use App\Processes\Data\RunLimit;

/**
 * A model of the agents subject, the one user of RunLimit: the placement check names RunLimit as misplaced.
 */
final class RunLimitHolder
{
    public function limit(): RunLimit
    {
        return new RunLimit();
    }
}
