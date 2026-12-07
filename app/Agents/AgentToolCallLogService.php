<?php

declare(strict_types=1);

namespace App\Agents;

use App\Resolvers\Agents\AgentResolver;
use App\Actors\ActorReference;
use App\Agents\Dtos\RecordedToolCall;
use App\Agents\Models\AgentToolCall;
use App\Http\Enums\PageData;
use App\Http\Events\PageDataChanged;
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


        // ----------[ Dependencies ]----------

        private Dispatcher $events,

    ) {}

    public function record(ActorReference $agent, RecordedToolCall $call): void
    {
        AgentToolCall::create($agent, $call);

        foreach (AgentResolver::one($agent->id)->resolve()->toolCallsPastLimit() as $older) {
            $older->drop();
        }

        $this->events->dispatch(new PageDataChanged(PageData::ToolCalls, $agent->id));
    }
}
