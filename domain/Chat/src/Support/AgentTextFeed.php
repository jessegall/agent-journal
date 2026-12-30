<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Domains\ChronologicalPosition;
use App\Engine\Options\None;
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
            $written = WrittenTextData::following($origin, $before, $piece);

            $this->keep($origin, $written);

            $shownBefore = $before->map($this->shownInHandOf(...));
            $words = ChatAgentTextData::after($this->shownInHandOf($written), $shownBefore);

            $this->send($origin, $inboxId, $words);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function forget(RunOrigin $origin, Option $openSince = new None()): void
    {
        foreach ($this->writtenIn($origin) as $written) {
            $this->keep($origin, $written->since($openSince->map(ChronologicalPosition::textOfMoment(...))));
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function withdraw(RunOrigin $origin): void
    {
        foreach (InboxSubject::inboxIdOf($origin->subject) as $inboxId) {
            foreach ($this->writtenIn($origin) as $written) {
                $empty = $written->withdrawn();

                $this->keep($origin, $empty);

                $this->send($origin, $inboxId, ChatAgentTextData::fromWrittenText($empty));
            }
        }
    }

    /**
     * Whether the agent wrote anything in the run, also what was taken off the pages again.
     */
    public function hasWritten(RunOrigin $origin): bool
    {
        return $this->writtenIn($origin)->isDefined();
    }

    /**
     * The text the agent is writing in the run, as far as it got; none when it wrote nothing yet.
     *
     * @param  RunOrigin  $origin
     * @return Option<ChatAgentTextData>
     */
    public function textOf(RunOrigin $origin): Option
    {
        return $this->writtenIn($origin)
            ->filter(static fn (WrittenTextData $written): bool => $written->hasWords())
            ->map($this->shownOf(...))
            ->map(ChatAgentTextData::fromWrittenText(...));
    }

    /**
     * Sends the words to the open pages of the chat, but not to the agent that wrote them.
     */
    private function send(RunOrigin $origin, string $inboxId, ChatAgentTextData $words): void
    {
        $userIds = $this->viewers->idsOf($inboxId, $origin->actorId);

        $this->events->dispatch(new ChatAgentWordsWritten($userIds, $inboxId, $words));
    }

    /**
     * Keeps what the agent wrote in the run, for the words that follow and for a page that opens halfway.
     */
    private function keep(RunOrigin $origin, WrittenTextData $written): void
    {
        $this->cache->put(self::keyOf($origin), $written->toArray(), self::KEPT_SECONDS_LIMIT);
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
     * The text as a user reads it: with the numbers of the records it names, without a word that only closes the turn.
     */
    private function shownOf(WrittenTextData $written): WrittenTextData
    {
        return $written->withoutNothingNew()->mapTexts($this->numbers->textsOf(...));
    }

    /**
     * The text the last words belong to, as a user reads it.
     */
    private function shownInHandOf(WrittenTextData $written): WrittenTextData
    {
        return $this->shownOf($written->inHand());
    }

    /**
     * The cache key of the texts a run is writing.
     */
    private static function keyOf(RunOrigin $origin): string
    {
        return "agent-texts:{$origin->subject}:{$origin->actorId}:{$origin->runId}";
    }
}
