<?php

declare(strict_types=1);

namespace App\Agents\Commands\StartAgent;

use App\Agents\AgentCommand;
use App\Agents\Dtos\AgentStart;
use App\Bus\Attributes\NeedsOneSnapshot;
use App\Support\Data\RecordIdentity;

/**
 * Starts a new agent on a driver and one of its accounts, with the model and effort chosen; its first run answers the
 * first message it is sent. An agent that starts one becomes its parent. The result is the new agent's id. The caller's
 * live session and account, and the profile used for the start, are read without locks.
 *
 * @extends AgentCommand<RecordIdentity>
 *
 * @deprecated
 */
#[NeedsOneSnapshot]
final readonly class StartAgentCommand extends AgentCommand
{
    public function __construct(public AgentStart $start) {}
}
