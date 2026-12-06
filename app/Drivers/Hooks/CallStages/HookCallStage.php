<?php

declare(strict_types=1);

namespace App\Drivers\Hooks\CallStages;

use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\Contracts\HookInput;
use App\Agents\Contracts\RunningToolTracker;
use App\Agents\Models\AgentStackRecord;
use App\Drivers\Hooks\DriverCapabilities;
use App\Drivers\Hooks\DriverReply;
use App\Drivers\Hooks\NativeHookObservation;
use App\States\Data\StackTarget;
use App\States\Decisions\StateReplyDecision;
use App\States\HookReply;
use App\Support\Inputs\Data\HookIdentity;
use Closure;

/**
 * One hook call as it enters the answer pipeline: the input, what the driver can take, the adapter's way to render
 * the reply, and whose call it is.
 */
final readonly class HookCallStage
{
    /**
     * @param  Closure(HookReply, AgentTextRenderer): DriverReply  $render  the driver adapter's reply to the final answer
     */
    public function __construct(
        public HookInput $input,
        public DriverCapabilities $capabilities,
        public Closure $render,
        public HookIdentity $identity,
        public StackTarget $target,
        public NativeHookObservation|null $observation = null,
    ) {}

    public function hookId(): string
    {
        return $this->identity->hookId;
    }

    /**
     * Records the tool call this hook starts or finishes, with the decision the agent was shown.
     */
    public function recordTool(RunningToolTracker $tools, StateReplyDecision $decision): void
    {
        $this->input->recordTool($tools, $this->target, $decision);
    }

    public function locked(AgentStackRecord $record): LockedCall
    {
        return new LockedCall($this, $record);
    }
}
