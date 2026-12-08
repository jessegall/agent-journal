<?php

declare(strict_types=1);

namespace App\Agents\Commands\RecordToolCall;

use App\Agents\Models\Agent;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Results\AfterCommit;
use App\Http\Enums\PageData;
use App\Http\Events\PageDataChanged;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Generator;

/**
 * Adds the call to the agent's log, drops the calls past AgentToolCall::LOG_LIMIT and notifies the open tool call page.
 */
final readonly class RecordToolCallHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private AgentResolver $agent,

    ) {}

    /**
     * @return Generator<int, AfterCommit, mixed, void>
     */
    public function handle(RecordToolCallCommand $command): Generator
    {
        $agent = $this->agent->resolve();

        $agent->createAgentToolCall($command->call);

        foreach ($agent->tool_calls_past_limit as $older) {
            $agent->deleteAgentToolCall($older->id);
        }

        $changed = new PageDataChanged(PageData::ToolCalls, $agent->id);

        yield $this->afterCommit($changed);
    }
}
