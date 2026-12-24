<?php

declare(strict_types=1);

namespace Domain\Chat\Entries\Factories;

use App\Engine\Options\Option;
use Domain\Chat\Data\AgentChangeData;
use Domain\Chat\Data\AgentChangeEntryData;
use Domain\Chat\Entries\Contracts\MarkEntryFactory;
use Domain\Chat\Entries\EntryAuthorList;
use Domain\Chat\Models\ChatMark;
use Override;

/**
 * Makes the line of each change of the agent, which stands across the conversation.
 */
final readonly class AgentChangeEntryFactory implements MarkEntryFactory
{
    public function __construct(private EntryAuthorList $authors) {}

    /**
     * {@inheritDoc}
     *
     * @return Option<AgentChangeEntryData>
     */
    #[Override]
    public function entryOf(ChatMark $mark): Option
    {
        return $mark->agent_change->map($this->entryWith($mark, ?));
    }

    /**
     * The entry of the mark with the change.
     */
    private function entryWith(ChatMark $mark, AgentChangeData $change): AgentChangeEntryData
    {
        return AgentChangeEntryData::from([
            ...$this->authors->valuesOf($mark),
            'text' => $change->text,
            'change' => $change,
        ]);
    }
}
