<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\TurnTextReceiver;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Dto\TurnTextPiece;
use Domain\Chat\Broadcasts\ChatAgentWordsWritten;
use Domain\Chat\Data\ChatAgentTextData;
use Domain\Core\Agents\InboxSubject;
use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Events\Dispatcher;
use Override;

/**
 * What an agent thinks and answers while it writes it: kept for a page that opens halfway, and sent to the open pages of
 * the chat its run works in.
 */
final readonly class AgentTextFeed implements TurnTextReceiver
{
    /**
     * How long the text in hand is kept, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 3600;

    public function __construct(
        private Dispatcher $events,
        private CacheManager $cache,
        private ChatViewerReader $viewers,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function receive(RunOrigin $origin, TurnTextPiece $piece): void
    {
        $words = ChatAgentTextData::from($piece);

        foreach (InboxSubject::inboxIdOf($origin->subject) as $inboxId) {
            $this->keep($origin, $piece, $words);

            $userIds = $this->viewers->idsOf($inboxId, $origin->actorId);

            $this->events->dispatch(new ChatAgentWordsWritten($userIds, $inboxId, $words));
        }
    }

    /**
     * The text the agent is writing in the run, as far as it got; none when it wrote nothing yet.
     *
     * @param  RunOrigin  $origin
     * @return Option<ChatAgentTextData>
     */
    public function textOf(RunOrigin $origin): Option
    {
        return Option::fromValue($this->cache->get(self::keyOf($origin)))->map(ChatAgentTextData::from(...));
    }

    /**
     * Keeps the words at the end of their text; the first words of a text take the place of the text before it.
     */
    private function keep(RunOrigin $origin, TurnTextPiece $piece, ChatAgentTextData $words): void
    {
        $text = $this->textOf($origin)
            ->filterNot(static fn (): bool => $piece->isFirst())
            ->map(static fn (ChatAgentTextData $kept): ChatAgentTextData => $kept->withWords($words))
            ->getOrElse($words);

        $this->cache->put(self::keyOf($origin), $text->toArray(), self::KEPT_SECONDS_LIMIT);
    }

    /**
     * The cache key of the text a run is writing.
     */
    private static function keyOf(RunOrigin $origin): string
    {
        return "agent-text:{$origin->subject}:{$origin->actorId}:{$origin->runId}";
    }
}
