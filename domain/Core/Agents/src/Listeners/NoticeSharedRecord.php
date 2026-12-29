<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Enums\AudienceType;
use App\Engine\Records\Events\RecordShared;
use App\Engine\Records\Events\RecordTransferred;
use App\Engine\Records\RecordReference;
use App\Engine\Search\Contracts\SearchableRecord;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\RecordNotice;
use Domain\Core\Agents\Messages\OutsideText;

/**
 * Lets an agent know once that a record was shared with it or is its own from now on, at its next tool or turn; it is
 * not started for that.
 */
final readonly class NoticeSharedRecord
{
    public function __construct(
        private AgentsApi $agents,
        private RecordTypeRegistry $types,
        private ActorNameReader $names,
    ) {}

    /**
     * Holds the line for the agent; nothing for a record shared with a project.
     */
    public function handle(RecordShared|RecordTransferred $event): void
    {
        if ($event instanceof RecordTransferred) {
            $this->notice($event->receiverId, $event->giverId, $event->record, 'agents.shared_record.given');

            return;
        }

        if ($event->audience->type->is(AudienceType::Actor)) {
            $this->notice($event->audience->id, $event->sharerId, $event->record, 'agents.shared_record.notice');
        }
    }

    /**
     * Holds the line for the actor when it is an agent, and another one than who the record comes from.
     */
    private function notice(string $actorId, string $fromId, string $record, string $line): void
    {
        if ($actorId === $fromId || ! $this->agents->exists(AgentFilters::forActors($actorId))) {
            return;
        }

        $reference = RecordReference::fromText($record);

        $text = __($line, [
            'name' => $this->names->nameOf($fromId),
            'record' => $record,
            'title' => OutsideText::nameOf($this->titleOf($reference)),
        ]);

        $this->agents->holdNotice(new RecordNotice($actorId, $reference, $text));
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
