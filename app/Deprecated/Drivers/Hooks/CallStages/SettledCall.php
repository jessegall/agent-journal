<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Hooks\CallStages;

use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Agents\Models\AgentStackRecord;
use App\Deprecated\States\HookReply;
use App\Deprecated\Drivers\Hooks\CallStages\HookCallStage;
use App\Deprecated\Drivers\Hooks\CallStages\RenderedCall;

/**
 * A hook call whose frames that left, arrived or came back on top were told so.
 *
 * @deprecated
 */
final readonly class SettledCall
{
    public function __construct(
        public HookCallStage $call,
        public AgentStackRecord $record,
        public HookReply $reply,
    ) {}

    /**
     * Whether the call came from one of these kinds of hook input.
     *
     * @param  list<class-string>  $inputs
     */
    public function isFromInputAmong(array $inputs): bool
    {
        return in_array($this->call->input::class, $inputs, true);
    }

    public function withReply(HookReply $reply): self
    {
        return clone ($this, ['reply' => $reply]);
    }

    /**
     * The call with the reply the driver adapter renders from its answer.
     */
    public function rendered(AgentTextRenderer $texts): RenderedCall
    {
        return new RenderedCall($this->call, $this->record, $this->reply, ($this->call->render)($this->reply, $texts));
    }
}
