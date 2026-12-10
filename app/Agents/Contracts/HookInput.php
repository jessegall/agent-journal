<?php

declare(strict_types=1);

namespace App\Agents\Contracts;

use App\Agents\Dtos\RunningToolChange;
use App\Bus\Contracts\Command;
use App\Drivers\Hooks\Enums\ContextStartType;
use App\Drivers\Hooks\Enums\ReplyType;
use App\States\AgentState;
use App\States\Contracts\Events\Event;
use App\States\Decisions\Contracts\ReplyPiece;
use App\States\Decisions\StateReplyDecision;
use App\States\Inputs\Contracts\HookHandler;
use App\Support\Inputs\Data\HookIdentity;
use App\Support\Inputs\Data\ToolResult;
use Generator;
use PhpOption\Option;

/**
 * One hook call of an agent driver, in the journal's own words; it asks a state for the matching answer.
 *
 * @deprecated
 */
interface HookInput
{
    /**
     * Who called the hook, in which session, and the call's id and digest.
     */
    public function identity(): HookIdentity;

    /**
     * The name of the state method that answers this hook.
     */
    public function methodName(): string;

    /**
     * Whether this hook can take an answer of that type: only a stop can be prevented, only a shell command rewritten.
     */
    public function accepts(ReplyType $type): bool;

    /**
     * Asks the state for its answer to this hook, by the one method of the state that belongs to it.
     *
     * @return ReplyPiece|Command<mixed>|Event|AgentState|Generator<int, ReplyPiece|Command<mixed>|Event|AgentState>|null
     */
    public function replyBy(HookHandler $state): ReplyPiece|Command|Event|AgentState|Generator|null;

    /**
     * Whether an answer of that type leaves the agent idle, so the reply's context reaches nobody: only an allowed stop
     * and a session's end do.
     */
    public function leavesAgentIdle(ReplyType $type): bool;

    /**
     * How this hook starts the agent's context, for a session start or a compaction; any other hook starts none.
     *
     * @return Option<ContextStartType>
     */
    public function contextStart(): Option;

    /**
     * The tool call this hook says finished; any other hook finishes none.
     *
     * @return Option<ToolResult>
     */
    public function finishedTool(): Option;

    /**
     * What the hook does to the running tool call, by the decision its answer shows: an admitted call starts or
     * finishes, and a new turn or context clears it; none for a hook that leaves it as it is.
     *
     * @return Option<RunningToolChange>
     */
    public function runningToolChange(StateReplyDecision $decision): Option;
}
