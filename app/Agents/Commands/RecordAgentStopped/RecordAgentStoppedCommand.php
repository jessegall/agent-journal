<?php

declare(strict_types=1);

namespace App\Agents\Commands\RecordAgentStopped;

use App\Agents\AgentCommand;
use App\Bus\Attributes\NeedsOneSnapshot;
use App\States\Data\StackTarget;

/**
 * A session's turn state records that its agent stopped after this turn with no work left: the stop is recorded once,
 * and the agent's parent is told. Notifying the parent reads its default inbox and the members who receive the notice.
 *
 * @extends AgentCommand<null>
 *
 * @deprecated
 */
#[NeedsOneSnapshot]
final readonly class RecordAgentStoppedCommand extends AgentCommand
{
    public function __construct(public string $turnId, public StackTarget $stack) {}
}
