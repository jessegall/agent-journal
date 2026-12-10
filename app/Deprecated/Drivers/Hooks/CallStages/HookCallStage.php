<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Hooks\CallStages;

use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Agents\Contracts\HookInput;
use App\Agents\Models\AgentStackRecord;
use App\Deprecated\Drivers\Hooks\DriverCapability;
use App\Deprecated\Drivers\Hooks\DriverReply;
use App\Deprecated\Drivers\Hooks\NativeHookObservation;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\HookReply;
use App\Deprecated\Support\Inputs\Data\HookIdentity;
use Closure;
use App\Deprecated\Drivers\Hooks\CallStages\LockedCall;

/**
 * One hook call as it enters the answer pipeline: the input, what the driver can take, the adapter's way to render
 * the reply, and whose call it is.
 *
 * @deprecated
 */
final readonly class HookCallStage
{
    /**
     * @param  Closure(HookReply, AgentTextRenderer): DriverReply  $render  the driver adapter's reply to the final answer
     */
    public function __construct(
        public HookInput $input,
        public DriverCapability $capabilities,
        public Closure $render,
        public HookIdentity $identity,
        public StackTarget $target,
        public NativeHookObservation|null $observation = null,
    ) {}

    public function hookId(): string
    {
        return $this->identity->hookId;
    }

    public function locked(AgentStackRecord $record): LockedCall
    {
        return new LockedCall($this, $record);
    }
}
