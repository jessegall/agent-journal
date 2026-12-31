<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Domains\ActorIds;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Core\Agents\Contracts;
use Domain\Core\Agents\Contracts\WordsSource;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\InboxMemberFilters;
use Domain\Core\Inboxes\KeptWork;
use Domain\Core\Inboxes\LeftUsers;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * Judges a turn by every chat whose words can have reached it.
 */
#[Scoped]
final readonly class PrivateTurns implements Contracts\PrivateTurns
{
    public function __construct(
        private DriverRunStore $runs,
        private InboxesApi $inboxes,
        private MainAgentReader $mainAgents,
        private ActorUserReader $users,
        private Journal $journal,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isPrivateTo(string $ownerId, string $actorId, string $runId): bool
    {
        return $this->runs->findById($runId)
            ->filter($this->isPrivateRun($ownerId, $actorId, ?))
            ->isDefined();
    }

    /**
     * Follows each chat of the run and of the agent's line back to the chats it was made in.
     */
    private function isPrivateRun(string $ownerId, string $actorId, DriverRunContract $run): bool
    {
        $waiting = $this->mainAgents->originInboxesOf($actorId);

        foreach ([...$run->subjects(), ...$this->heldSubjects($actorId)] as $subject) {
            $inbox = InboxSubject::inboxIdOf($subject);

            if ($inbox->isEmpty()) {
                return false;
            }

            $waiting[] = $inbox->get();
        }

        $seen = [];

        while ($waiting !== []) {
            $inboxId = array_pop($waiting);

            if (isset($seen[$inboxId])) {
                continue;
            }

            if (! $this->isOfOwnerAlone($ownerId, $inboxId)) {
                return false;
            }

            $seen[$inboxId] = true;

            $waiting = [...$waiting, ...$this->madeIn($inboxId)];
        }

        return true;
    }

    /**
     * The subjects behind what the agent holds, as each domain that hands out words knows them.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    private function heldSubjects(string $actorId): array
    {
        $subjects = [];

        foreach ($this->journal->extensions()->implementing(WordsSource::class)->make() as $source) {
            $subjects = [...$subjects, ...$source->subjectsHeldBy($actorId)];
        }

        return $subjects;
    }

    /**
     * Whether the chat has members, and everyone who is or was one is the user or works for the user.
     */
    private function isOfOwnerAlone(string $ownerId, string $inboxId): bool
    {
        $filters = InboxMemberFilters::inInbox($inboxId);
        $memberIds = $this->inboxes->findMembers($filters, new ActorIds());

        if ($memberIds === []) {
            return false;
        }

        $leftIds = $this->inboxes->findMany(InboxFilters::all()->only($inboxId), new LeftUsers());

        return $this->users->allUnder($ownerId, [...$memberIds, ...$leftIds]);
    }

    /**
     * The inboxes the turn that made this one counted for.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    private function madeIn(string $inboxId): array
    {
        $inboxIds = [];

        foreach ($this->inboxes->findMany(InboxFilters::all()->only($inboxId), new KeptWork()) as $subject) {
            $inboxIds = [...$inboxIds, ...InboxSubject::inboxIdOf($subject)];
        }

        return $inboxIds;
    }
}
