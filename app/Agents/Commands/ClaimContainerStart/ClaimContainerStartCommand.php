<?php

declare(strict_types=1);

namespace App\Agents\Commands\ClaimContainerStart;

use App\Agents\AgentCommand;
use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Enums\CommandEntry;

/** @extends AgentCommand<bool> */
#[CommandEntryAttribute(CommandEntry::DriverWorker)]
final readonly class ClaimContainerStartCommand extends AgentCommand
{
    public function __construct(public string $sessionId, public string $turnId, public string $containerId) {}
}
