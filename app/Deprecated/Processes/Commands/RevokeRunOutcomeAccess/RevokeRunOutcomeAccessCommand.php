<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\RevokeRunOutcomeAccess;

use App\Deprecated\Processes\ProcessCommand;

/**
 * The run's owner takes back the outcome entitlement its request gave a user: the user's receipt leaves their list
 * and count, and their open views drop what they show.
 *
 * @extends ProcessCommand<null>
 *
 * @deprecated
 */
final readonly class RevokeRunOutcomeAccessCommand extends ProcessCommand
{
    public function __construct(public string $runId) {}
}
