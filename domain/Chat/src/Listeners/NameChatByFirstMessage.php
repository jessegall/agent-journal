<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use Domain\Chat\Jobs\EndChatNaming;
use Domain\Chat\Jobs\NameChat;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\MessageCreated;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Has a chat that started without a name named after its first message, within a minute or else by its first words.
 */
final readonly class NameChatByFirstMessage
{
    /**
     * How long, in seconds, a chat waits for its name.
     */
    private const int NAMING_SECONDS = 60;

    public function __construct(
        private InboxesApi $inboxes,
        private Dispatcher $jobs,
    ) {}

    /**
     * Queues the naming of a chat without a name; a later message never asks for another one.
     */
    public function handle(MessageCreated $created): void
    {
        if ($created->number !== 1) {
            return;
        }

        foreach ($this->inboxes->findById($created->inboxId)->filter(self::isUnnamed(...)) as $inbox) {
            $until = Carbon::now()->addSeconds(self::NAMING_SECONDS);

            $this->inboxes->awaitName($inbox->id, $until);
            $this->jobs->dispatch(new NameChat($inbox->id, $created->messageId, $inbox->labelRevision));
            $this->jobs->dispatch((new EndChatNaming($inbox->id, $created->messageId, $inbox->labelRevision))->delay($until));
        }
    }

    /**
     * Whether the chat has no name of its own.
     */
    private static function isUnnamed(InboxContract $inbox): bool
    {
        return Str::lower($inbox->label) === Str::lower(__('chat.unnamed'));
    }
}
