<?php

declare(strict_types=1);

namespace App\Processes\Commands\RevokeRunOutcomeAccess;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Processes\Policies\ProcessPolicy;
use App\Processes\ProcessCommand;

/**
 * The run's owner takes back the outcome entitlement its request gave a user: the user's receipt leaves their list
 * and count, and their open views drop what they show.
 *
 * @extends ProcessCommand<null>
 */
#[Authorize(ProcessPolicy::class, AccessType::Update)]
final readonly class RevokeRunOutcomeAccessCommand extends ProcessCommand
{
    public function __construct(public string $runId) {}
}
