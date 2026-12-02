<?php

declare(strict_types=1);

namespace Domain\Memory\Support;

use App\Agents\Data\AgentText;
use App\Support\ActorReference;
use Domain\Memory\Models\Memory;

/**
 * The named reads of an agent's memories: the reminders they give, heaviest first.
 */
final readonly class MemoryReminderReader
{
    /**
     * @return list<AgentText>
     */
    public function remindersFor(ActorReference $actor): array
    {
        return array_map(
            fn (string $text) => AgentText::of('memory.reminder', ['text' => $text]),
            Memory::resolveTextsOf($actor),
        );
    }
}
