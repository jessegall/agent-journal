<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatMessageHitData;
use Domain\Chat\Data\ChatMessageSearchData;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;
use Override;

/**
 * Reads the messages of the open chat that hold the words searched for.
 *
 * @implements PageResolver<ChatMessageSearchData>
 */
final readonly class ChatMessageSearchResolver implements PageResolver
{
    /**
     * The most messages one search gives.
     */
    private const int HIT_LIMIT = 100;

    public function __construct(
        private ChatRequest $request,
        private InboxesApi $inboxes,
        private ActorResolver $actors,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): ChatMessageSearchData
    {
        $searched = $this->request->findWords();
        $messages = $searched->map($this->messagesHolding(...))->getOrElse([]);
        $shown = array_slice($messages, 0, self::HIT_LIMIT);

        return ChatMessageSearchData::from([
            'words' => $searched,
            'hits' => $this->hitsOf($shown),
            'isCut' => count($messages) > self::HIT_LIMIT,
        ]);
    }

    /**
     * The newest messages that hold the words, one more than a search gives, the newest first.
     *
     * @param  string  $words
     * @return list<MessageContract>
     */
    private function messagesHolding(string $words): array
    {
        $filters = MessageFilters::inInbox($this->request->recordId())
            ->containingWords($words)
            ->withoutNarration()
            ->last(self::HIT_LIMIT + 1);

        return array_reverse($this->inboxes->findMessages($filters)->values()->all());
    }

    /**
     * The messages as hits, each writer's name read once.
     *
     * @param  list<MessageContract>  $messages
     * @return list<ChatMessageHitData>
     */
    private function hitsOf(array $messages): array
    {
        $names = [];

        $hits = [];

        foreach ($messages as $message) {
            $names[$message->actorId] ??= $this->actors->actorOf($message->actorId)->name();

            $hits[] = ChatMessageHitData::from([
                'id' => $message->id,
                'writer' => $names[$message->actorId],
            ]);
        }

        return $hits;
    }
}
