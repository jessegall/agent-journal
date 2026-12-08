<?php

declare(strict_types=1);

namespace App\Agents\Commands\ReleaseTurnDispatchClaims;

use App\Agents\AgentCommand;
use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;

/**
 * The dispatcher, as it starts, takes back every turn a dispatcher that was killed still held, so they are due at once
 * instead of when their claims run out.
 *
 * @extends AgentCommand<null>
 */
#[HandledBy(ReleaseTurnDispatchClaimsHandler::class)]
#[CommandEntryAttribute(CommandEntry::DriverWorker, 'turn dispatch claims release')]
final readonly class ReleaseTurnDispatchClaimsCommand extends AgentCommand
{
    public function __construct(
        public int $limit,
    ) {}
}
