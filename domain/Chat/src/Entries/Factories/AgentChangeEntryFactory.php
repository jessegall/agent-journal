<?php

declare(strict_types=1);

namespace Domain\Chat\Entries\Factories;

use App\Engine\Options\Option;
use Domain\Chat\Data\AgentChangeData;
use Domain\Chat\Data\AgentChangeEntryData;
use Domain\Chat\Entries\Contracts\MarkEntryFactory;
use Domain\Chat\Entries\Dto\ReportedRecord;
use Domain\Chat\Entries\EntryAuthorList;
use Domain\Chat\Models\ChatMark;
use Override;

/**
 * Makes the line of each change of the agent, which stands across the conversation.
 */
final readonly class AgentChangeEntryFactory implements MarkEntryFactory
{
    /**
     * @param  EntryAuthorList  $authors
     * @param  array<string, ReportedRecord>  $records  those the viewer may read, by their reference
     */
    public function __construct(private EntryAuthorList $authors, private array $records = []) {}

    /**
     * {@inheritDoc}
     *
     * @return Option<AgentChangeEntryData>
     */
    #[Override]
    public function entryOf(ChatMark $mark): Option
    {
        return $mark->agent_change->map(fn (AgentChangeData $change): AgentChangeEntryData => $this->entryWith(
            $mark,
            $this->named($change),
        ));
    }

    /**
     * The line that reports on a record with the name of the record, when the viewer may read it.
     */
    private function named(AgentChangeData $change): AgentChangeData
    {
        foreach ($change->reportedRecord as $reference) {
            foreach (Option::fromArraysValue($this->records, $reference) as $record) {
                return $change->naming($this->sentenceOf($change, $record), $record->action);
            }
        }

        return $change;
    }

    /**
     * Who reported on the record, in words.
     */
    private function sentenceOf(AgentChangeData $change, ReportedRecord $record): string
    {
        return __('chat.brief.reported', [
            'name' => $change->reporter->get(),
            'record' => $record->name,
        ]);
    }

    /**
     * The entry of the mark with the change.
     */
    private function entryWith(ChatMark $mark, AgentChangeData $change): AgentChangeEntryData
    {
        return AgentChangeEntryData::from($this->authors->headOf($mark), [
            'text' => $change->text,
            'change' => $change,
        ]);
    }
}
