<?php

declare(strict_types=1);

namespace App\Agents\Commands\ClaimTurnStart;

use App\Agents\AgentCommand;
use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;

/**
 * @extends AgentCommand<bool>
 */
#[HandledBy(ClaimTurnStartHandler::class)]
#[CommandEntryAttribute(CommandEntry::DriverWorker, 'claim reserved turn')]
final readonly class ClaimTurnStartCommand extends AgentCommand
{
    public function __construct(public string $sessionId, public string $turnId) {}
}
