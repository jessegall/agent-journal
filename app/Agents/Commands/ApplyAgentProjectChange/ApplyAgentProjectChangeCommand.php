<?php

declare(strict_types=1);

namespace App\Agents\Commands\ApplyAgentProjectChange;

use App\Accounts\Enums\CommandEntry;
use App\Attributes\Commands\Entry;
use App\Support\Command;

/**
 * @extends Command<void>
 */
#[Entry(CommandEntry::HostControl)]
final readonly class ApplyAgentProjectChangeCommand extends Command
{
    public function __construct(public string $agentId, public string $changeId) {}
}
