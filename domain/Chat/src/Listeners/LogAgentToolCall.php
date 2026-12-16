<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\DisplayOnly;
use App\Engine\Sessions\Events\HookCalled;
use Domain\Chat\Data\ChatAgentActivityData;
use Domain\Chat\Support\AgentActivityFeed;

/**
 * Shows each tool an agent requests in the status line of its chats; a shell call shows through the commands it
 * starts instead.
 */
final readonly class LogAgentToolCall implements DisplayOnly
{
    public function __construct(private AgentActivityFeed $feed) {}

    /**
     * Adds the requested tool to the agent's activities.
     */
    public function handle(HookCalled $call): void
    {
        $isToolWithoutCommands = $call->isToolRequest() && $call->shell->isEmpty();

        if (! $isToolWithoutCommands) {
            return;
        }

        foreach ($call->toolUseId as $key) {
            $this->feed->add(ChatAgentActivityData::ofTool($key, $call));
        }
    }
}
