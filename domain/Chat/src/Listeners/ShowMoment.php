<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\UserActorType;
use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\Contracts\ActorChatMomentEvent;
use App\Engine\Records\Contracts\MomentEvent;
use App\Engine\Sessions\Contracts\CurrentRun;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\ArchiveFilter;
use Domain\Core\Inboxes\InboxFilters;

/**
 * Shows a record in the conversation where it came up or in the chat where it was shared.
 */
#[DisplayOnly]
final readonly class ShowMoment
{
    public function __construct(
        private CommandBus $commands,
        private CurrentRun $run,
        private ActorResolver $actors,
        private CurrentActor $current,
        private UserActorType $users,
        private InboxesApi $inboxes,
    ) {}

    /**
     * Writes the record's place in the conversation it belongs to.
     */
    public function handle(MomentEvent $event): void
    {
        if ($event instanceof ActorChatMomentEvent) {
            $this->showInSharedChat($event);

            return;
        }

        foreach ($this->run->subject()->flatMap(InboxSubject::inboxIdOf(...)) as $inboxId) {
            $this->showIn($event, $inboxId);
        }
    }

    /**
     * Shows the user's record in the newest active chat they share with the recipient.
     */
    private function showInSharedChat(ActorChatMomentEvent $event): void
    {
        $writer = $this->actors->actorOf($event->writerActorId);

        if (! $this->users->includes($writer)) {
            return;
        }

        $recipient = $this->actors->actorOf($event->actorId);
        $filters = InboxFilters::forActor($recipient)->alsoWith($writer)->matching(ArchiveFilter::Active)->limit(1);

        foreach ($this->inboxes->findMany($filters) as $inbox) {
            $this->current->actingAs($writer->actorId(), fn () => $this->showIn($event, $inbox->id));
        }
    }

    /**
     * Writes the record's place in the named chat when the event shows a record.
     */
    private function showIn(MomentEvent $event, string $inboxId): void
    {
        foreach ($event->shownRecord() as $record) {
            $data = CreateChatMarkData::ofRecord($record);

            $this->commands->dispatch(new CreateChatMarkCommand($inboxId, $data));
        }
    }
}
