<?php

declare(strict_types=1);

namespace Domain\Books\Http;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Books\Contracts\WriterChatSource;
use Domain\Books\Data\BookWriterData;
use Domain\Books\Data\WriterChatData;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Override;

/**
 * Finds the chat of the viewer of a book with its writer, the one they wrote in last.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class WriterChatFinder implements WriterChatSource
{
    public function __construct(
        private InboxesApi $inboxes,
        private CurrentActor $current,
        private ActorResolver $actors,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function chatWith(string $writerId, BookWriterData $writer): Option
    {
        $viewer = $this->current->actor();

        if ($viewer->actorId() === $writerId) {
            return new None();
        }

        $chats = InboxFilters::shownTo($viewer)->lastWrittenFirst();
        $filters = $this->actors->findActor($writerId)->map($chats->alsoWith(...));

        return $filters->flatMap($this->inboxes->findFirst(...))->map(self::chatFrom(?, $writer));
    }

    /**
     * The chat with what its writer is called and looks like.
     */
    private static function chatFrom(InboxContract $chat, BookWriterData $writer): WriterChatData
    {
        return WriterChatData::from([
            'inboxId' => $chat->id,
            'name' => $writer->name,
            'mark' => $writer->mark,
        ]);
    }
}
