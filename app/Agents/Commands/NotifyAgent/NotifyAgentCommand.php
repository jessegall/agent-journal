<?php

declare(strict_types=1);

namespace App\Agents\Commands\NotifyAgent;

use App\Agents\AgentCommand;
use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;

/**
 * Hands a journal notice to an agent as work of its live session, so it reads it at once; answers whether the agent
 * had a live session to take it. Only a restart that wakes an agent and an answered question's notice run it.
 *
 * @extends AgentCommand<bool>
 */
#[HandledBy(NotifyAgentHandler::class)]
#[CommandEntryAttribute(CommandEntry::EngineCleanup)]
final readonly class NotifyAgentCommand extends AgentCommand
{
    public function __construct(public string $agentId, public string $key, public string $text) {}
}
