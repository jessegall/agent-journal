<?php

declare(strict_types=1);

namespace App\Agents;

use App\Actors\ActorReference;
use App\Agents\Dtos\RecordedToolCall;
use App\Agents\Models\AgentToolCall;
use App\Http\Enums\PageData;
use App\Http\Events\PageDataChanged;
use App\Resolvers\Agents\AgentToolCallResolver;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * An agent's rolling log of its MCP tool calls: each call is kept, and the log holds only the newest
 * AgentToolCall::LOG_LIMIT of them.
 */
final readonly class AgentToolCallLogService
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private AgentToolCallResolver $call,

        // ----------[ Dependencies ]----------

        private Dispatcher $events,

    ) {}

    public function record(ActorReference $agent, RecordedToolCall $call): void
    {
        AgentToolCall::create($agent, $call);

        foreach ($this->call->pastLimitFor($agent)->resolve() as $older) {
            $older->drop();
        }

        $this->events->dispatch(new PageDataChanged(PageData::ToolCalls, $agent->id));
    }
}
