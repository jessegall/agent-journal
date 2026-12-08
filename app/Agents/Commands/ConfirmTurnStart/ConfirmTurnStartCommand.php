<?php

declare(strict_types=1);

namespace App\Agents\Commands\ConfirmTurnStart;

use App\Agents\AgentCommand;
use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;

/**
 * @extends AgentCommand<null>
 */
#[HandledBy(ConfirmTurnStartHandler::class)]
#[CommandEntryAttribute(CommandEntry::DriverWorker, 'confirm reserved turn')]
final readonly class ConfirmTurnStartCommand extends AgentCommand
{
    public function __construct(public string $sessionId, public string $turnId, public string $containerId) {}
}
