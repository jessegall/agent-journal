<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Enums\AudienceType;
use App\Engine\Records\Events\RecordShared;
use App\Engine\Records\RecordReference;
use App\Engine\Search\Contracts\SearchableRecord;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\RecordNotice;

/**
 * Lets an agent know once that a record was shared with it, at its next tool or turn; it is not started for that.
 */
final readonly class NoticeSharedRecord
{
    public function __construct(
        private AgentsApi $agents,
        private RecordTypeRegistry $types,
        private ActorNameReader $names,
    ) {}

    /**
     * Holds the line for the agent; nothing for a record shared with a project or with a user.
     */
    public function handle(RecordShared $event): void
    {
        $actorId = $event->audience->id;

        if ($event->audience->type->isNot(AudienceType::Actor) || $actorId === $event->sharerId) {
            return;
        }

        if (! $this->agents->exists(AgentFilters::forActors($actorId))) {
            return;
        }

        $record = RecordReference::fromText($event->record);

        $line = __('agents.shared_record.notice', [
            'name' => $this->names->nameOf($event->sharerId),
            'record' => $event->record,
            'title' => $this->titleOf($record),
        ]);

        $this->agents->holdNotice(new RecordNotice($actorId, $record, $line));
    }

    /**
     * The words the record is found by; its reference for one that is gone meanwhile.
     */
    private function titleOf(RecordReference $record): string
    {
        foreach ($this->types->findRecord($record) as $found) {
            if ($found instanceof SearchableRecord) {
                return $found->searchHit()->title;
            }
        }

        return $record->toText();
    }
}
