<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReplayResult;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Processes\Policies\ProcessPolicy;

/**
 * A user, or the actor who ran it, replays a finished normal segment's retained output with the now active approved
 * reader: a new assessment linked to the old one, and a receipt when it is valid. The answer is the receipt id, or
 * empty.
 *
 * @extends Command<string>
 */
#[Authorize(ProcessPolicy::class, AccessType::Test)]
final readonly class ReplayResultCommand extends Command
{
    public function __construct(public string $segmentRunId) {}
}
