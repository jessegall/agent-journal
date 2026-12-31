<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use Domain\Chat\Data\StartedAgentActivityData;
use Domain\Chat\Data\StartedAgentCallData;
use Domain\Chat\Data\TalkMessageData;
use Domain\Chat\Support\ReadableAgentWork;
use Illuminate\Container\Attributes\Bind;

/**
 * What an agent did and wrote, for a page of another domain. It gives nothing to a viewer who may not read the agent.
 */
#[Bind(ReadableAgentWork::class)]
interface AgentWorkReader
{
    /**
     * What the agent did with its tools, the newest first.
     *
     * @param  string  $agentId
     * @return list<StartedAgentActivityData>
     */
    public function activityOf(string $agentId): array;

    /**
     * What the opened line of the agent's work stands for, by the key of the line.
     *
     * @param  string  $agentId
     * @param  string  $key
     * @return list<StartedAgentCallData>
     */
    public function openedCallOf(string $agentId, string $key): array;

    /**
     * What the agent and the agent that started it wrote each other, in the order of the chat; of one that was not
     * started from a chat, what stands in the inbox the two share.
     *
     * @param  string  $agentId
     * @return list<TalkMessageData>
     */
    public function talkOf(string $agentId): array;

    /**
     * The broadcasts after which the activity is read again, of this agent alone.
     *
     * @param  string  $agentId
     * @return list<string>
     */
    public function activityEvents(string $agentId): array;

    /**
     * The broadcasts after which the talk is read again, of this agent alone.
     *
     * @param  string  $agentId
     * @return list<string>
     */
    public function talkEvents(string $agentId): array;
}
