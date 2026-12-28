<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\TurnTextReceiver;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Dto\TurnTextPiece;
use App\Http\Support\RecordNumberWriter;
use Domain\Chat\Broadcasts\ChatAgentWordsWritten;
use Domain\Chat\Data\ChatAgentTextData;
use Domain\Chat\Data\WrittenTextData;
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
        private RecordNumberWriter $numbers,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function receive(RunOrigin $origin, TurnTextPiece $piece): void
    {
        foreach (InboxSubject::inboxIdOf($origin->subject) as $inboxId) {
            $before = $this->writtenIn($origin);
            $written = WrittenTextData::following($origin->runId, $before, $piece);

            $this->cache->put(self::keyOf($origin), $written->toArray(), self::KEPT_SECONDS_LIMIT);

            $shown = $before
                ->map(fn (WrittenTextData $text): array => $this->shownOf($text)->blocks())
                ->getOrElse([]);

            $words = ChatAgentTextData::after($this->shownOf($written), $shown);
            $userIds = $this->viewers->idsOf($inboxId, $origin->actorId);

            $this->events->dispatch(new ChatAgentWordsWritten($userIds, $inboxId, $words));
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function forget(RunOrigin $origin): void
    {
        $this->cache->forget(self::keyOf($origin));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function withdraw(RunOrigin $origin): void
    {
        foreach (InboxSubject::inboxIdOf($origin->subject) as $inboxId) {
            foreach ($this->writtenIn($origin) as $written) {
                $words = ChatAgentTextData::withdrawn($origin->runId, $written->position + 1);
                $userIds = $this->viewers->idsOf($inboxId, $origin->actorId);

                $this->events->dispatch(new ChatAgentWordsWritten($userIds, $inboxId, $words));
            }
        }

        $this->forget($origin);
    }

    /**
     * The text the agent is writing in the run, as far as it got; none when it wrote nothing yet.
     *
     * @param  RunOrigin  $origin
     * @return Option<ChatAgentTextData>
     */
    public function textOf(RunOrigin $origin): Option
    {
        return $this->writtenIn($origin)->map($this->shownOf(...))->map(ChatAgentTextData::fromWrittenText(...));
    }

    /**
     * The words the agent wrote in the run so far; none before the first.
     *
     * @param  RunOrigin  $origin
     * @return Option<WrittenTextData>
     */
    private function writtenIn(RunOrigin $origin): Option
    {
        return Option::fromValue($this->cache->get(self::keyOf($origin)))->map(WrittenTextData::from(...));
    }

    /**
     * The text as a user reads it, with the numbers of the records it names.
     */
    private function shownOf(WrittenTextData $written): WrittenTextData
    {
        return $written->mapTexts($this->numbers->textsOf(...));
    }

    /**
     * The cache key of the text a run is writing.
     */
    private static function keyOf(RunOrigin $origin): string
    {
        return "agent-text:{$origin->subject}:{$origin->actorId}:{$origin->runId}";
    }
}
