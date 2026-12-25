<?php

declare(strict_types=1);

namespace Domain\Books\Http;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Books\Contracts\AskSource;
use Domain\Books\Data\AskData;
use Domain\Books\Http\Support\BookFactsReader;
use Domain\Books\Models\Book;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Override;

/**
 * Lets the viewer of a book ask its writer in the chat they wrote in last.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ChatAskSource implements AskSource
{
    public function __construct(
        private InboxesApi $inboxes,
        private CurrentActor $current,
        private ActorResolver $actors,
        private BookFactsReader $facts,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function askAbout(Book $book): Option
    {
        $viewer = $this->current->actor();

        if ($viewer->actorId() === $book->actor_id) {
            return new None();
        }

        $chats = $this->actors->findActor($book->actor_id)->flatMap(fn ($writer): Option => $this->inboxes->findFirst(
            InboxFilters::shownTo($viewer)->alsoWith($writer)->lastWrittenFirst(),
        ));

        $writer = $this->facts->factsOfOne($book)->writer;

        return $chats->map(static fn (InboxContract $chat): AskData => AskData::from([
            'inboxId' => $chat->id,
            'name' => $writer->name,
            'mark' => $writer->mark,
        ]));
    }
}
