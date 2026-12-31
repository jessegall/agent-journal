<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Http\Data\PanelItemData;
use Domain\Chat\Data\StartedAgentPanelItemData;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Dto\WorkProgress;

/**
 * Writes a child agent as its row in the list of the chat it was started in.
 */
final readonly class StartedAgentRowWriter
{
    public function __construct(private DriverRegistry $drivers) {}

    /**
     * The row, which opens the child agent beside the chat.
     */
    public function rowOf(AgentContract $agent, WorkProgress $progress, string $inboxId): PanelItemData
    {
        $address = route('chats.subagents.show', [
            'inbox' => $inboxId,
            'record' => $agent->id,
        ]);

        $awaited = $progress->awaitedAgentId()->map(TalkAddress::ofStarted($inboxId, ?));

        $driver = $this->drivers->markOf($agent->driver);

        return StartedAgentPanelItemData::ofChild($agent, $progress, $driver, $address, $awaited);
    }
}
