<?php

declare(strict_types=1);

namespace App\Agents\Commands\StartAgent;

use App\Agents\AgentCommand;
use App\Agents\AgentCreationAccess;
use App\Agents\Dtos\AgentStart;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Support\Data\RecordIdentity;

/**
 * Starts a new agent on a driver and one of its accounts, with the model and effort chosen; its first run answers the
 * first message it is sent. An agent that starts one becomes its parent. The result is the new agent's id. The caller's
 * live session and account, and the profile used for the start, are read without locks.
 *
 * @extends AgentCommand<RecordIdentity>
 */
#[ReadsOneSnapshot]
#[HandledBy(StartAgentHandler::class)]
#[Authorize(AgentPolicy::class, AccessType::Create, AgentCreationAccess::class)]
final readonly class StartAgentCommand extends AgentCommand
{
    public function __construct(public AgentStart $start) {}
}
