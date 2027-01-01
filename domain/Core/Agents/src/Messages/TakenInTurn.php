<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\Ids;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\HookEventLog;
use App\Engine\Sessions\HookEventRunner;
use App\Engine\States\Contracts\KnownFrameReader;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Contracts\OutsiderReader;
use Domain\Core\Agents\States\AgentsRootState;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\TurnMessagesSource;
use Domain\Core\Inboxes\MessageFilters;
use Override;

/**
 * The messages an agent read since its turn began with one, in any inbox.
 */
final readonly class TakenInTurn implements TurnMessagesSource
{
    /**
     * A turn that took more messages than this cannot be told.
     */
    private const int MOST_MESSAGES = 100;

    /**
     * The most waiting hooks looked at for words they gave.
     */
    private const int MOST_WAITING = 100;

    public function __construct(
        private OutsiderReader $outsiders,
        private KnownFrameReader $frames,
        private ActorResolver $actors,
        private InboxesApi $inboxes,
        private HookEventLog $hooks,
        private HookEventRunner $runner,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function takenBy(string $inboxId, string $writerId): Option
    {
        if (! $this->outsiders->isIn($inboxId)) {
            return new Some([]);
        }

        if ($this->isBehind($writerId)) {
            return new None();
        }

        foreach ($this->frames->heldBy(AgentsRootState::class, [$writerId]) as $state) {
            foreach ($state->messageTurnBeganAt as $beganAt) {
                return $this->readSince(CarbonImmutable::parse($beganAt), $writerId);
            }
        }

        return new Some([]);
    }

    /**
     * Whether a message the writer was given may not be noted yet, once its waiting hooks are handled.
     */
    private function isBehind(string $writerId): bool
    {
        $this->runner->handleWaiting($writerId);

        // Within its own handling the hooks before this one are noted already.
        if ($this->runner->isHandling($writerId)) {
            return false;
        }

        // A worker may hold them this instant; only one that gave words can leave a message out.
        return $this->hooks->hasWaitingWordsFor($writerId, self::MOST_WAITING);
    }

    /**
     * The messages the writer read since that time; none when there are too many to list them all.
     *
     * @param  CarbonImmutable  $since
     * @param  string  $writerId
     * @return Option<list<string>>
     */
    private function readSince(CarbonImmutable $since, string $writerId): Option
    {
        $reader = $this->actors->actorOf($writerId);
        $filters = MessageFilters::all()->readSince($since, $reader)->limit(self::MOST_MESSAGES + 1);
        $ids = $this->inboxes->findMessages($filters, new Ids());

        return Option::when(count($ids) <= self::MOST_MESSAGES, $ids);
    }
}
