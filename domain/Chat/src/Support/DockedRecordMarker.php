<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Contracts\CurrentRun;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Dto\MarkWriter;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\Contracts\AgentActorType;
use Domain\Core\Inboxes\Contracts\InboxContract;

/**
 * Gives a docked record its one place in the chat.
 */
final readonly class DockedRecordMarker
{
    public function __construct(
        private CurrentActor $actors,
        private CurrentRun $run,
        private AgentActorType $agents,
    ) {}

    /**
     * Puts the record in the chat as an entry of whoever acts; one that stands there already, also as a line that
     * opens it, stays where it is.
     */
    public function mark(InboxContract $inbox, RecordReference $record): void
    {
        if (ChatMark::query()->inInbox($inbox->id)->opening($record)->exists()) {
            return;
        }

        foreach ($this->actors->acting() as $actor) {
            $writer = new MarkWriter($actor, $this->agents, $this->run->subject());

            ChatMark::create($inbox, $writer, None::create(), CreateChatMarkData::ofRecord($record));
        }
    }
}
