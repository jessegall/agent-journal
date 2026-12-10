<?php

declare(strict_types=1);

namespace App\Http\Listeners;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Bus\Contracts\Events\Listener;
use App\Http\Contracts\ListAudience;
use App\Http\Contracts\ListSubjectFact;
use App\Http\Events\AgentActivityChanged;
use App\Http\Events\LiveValueInvalidated;
use App\Http\Events\RunOutputChanged;
use App\Http\Navigation\Contracts\AgentActivityUpdate;
use App\Http\Navigation\Contracts\ClientUpdate;
use App\Http\Navigation\Contracts\LiveValueChanged;
use App\Http\Navigation\Support\Contracts\Events\InboxScopedFact;
use App\Messages\Contracts\AdmittedAudience;
use App\Processes\Events\RunChanged;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\IdList;
use Generator;
use Inertia\ResponseFactory;
use Psr\Log\LoggerInterface;

/**
 * Turns each committed fact that changes what a page shows into the events of exactly what it changed, for the users
 * Access allows: its lists, its live value, its run or the agents' activity. The producers raise their facts after
 * commit and know nothing of the browser.
 */
final readonly class BroadcastPageChange implements Listener
{
    public function __construct(
        private AdmittedAudience $recipients,
        private LoggerInterface $log,
        private ResponseFactory $inertia,
        private ListAudience $lists,
    ) {}

    public function handle(ClientUpdate $fact): Generator
    {
        $userIds = $this->userIds($fact);

        $userCount = count($userIds);
        $this->log->info('A page fact was committed.', ['fact' => $fact::class, 'users' => $userCount]);

        if (! IdList::hasAny($userIds)) {
            return;
        }

        foreach ($this->updatesOf($fact, ...$userIds) as $update) {
            yield $update;
        }
    }

    /**
     * The events of one fact: the lists it changed, then its live value, or its run and the agents' activity.
     *
     * @param  string|list<string>  ...$userIds
     * @return list<LiveValueInvalidated|RunOutputChanged|AgentActivityChanged>
     */
    private function updatesOf(ClientUpdate $fact, array|string ...$userIds): array
    {
        $flatIds = IdList::flatten($userIds);
        $updates = $this->listInvalidations($fact, $flatIds);

        if ($this->isLiveValueChanged($fact)) {
            $updates[] = new LiveValueInvalidated($fact->eventName(), $flatIds, $this->payloadOf($fact));

            return $updates;
        }

        if (self::isRunUpdate($fact)) {
            $updates[] = new RunOutputChanged($fact->runId, $flatIds);
        }

        if (self::isActivityUpdate($fact)) {
            $updates[] = new AgentActivityChanged($flatIds);
        }

        return $updates;
    }

    /**
     * One invalidation per list event, to the users admitted to that list: a user admitted to several lists the fact
     * changed under one event name gets it once. A fact that names no list changes none.
     *
     * @param  string|list<string>  ...$userIds
     * @return list<LiveValueInvalidated>
     */
    private function listInvalidations(ClientUpdate $fact, array|string ...$userIds): array
    {
        if (! $this->isListSubjectFact($fact)) {
            return [];
        }

        $usersByEvent = [];

        foreach ($fact->listSubjects() as $subject) {
            foreach ($this->lists->admittedTo($subject, ...$userIds) as $userId) {
                $usersByEvent[$subject->eventName()][$userId] = $userId;
            }
        }

        $invalidations = [];

        foreach ($usersByEvent as $eventName => $users) {
            $invalidations[] = new LiveValueInvalidated($eventName, array_values($users));
        }

        return $invalidations;
    }

    /**
     * @return list<string>
     */
    private function inboxUserIds(InboxScopedFact $fact): array
    {
        $users = InboxResolver::one($fact->scopedInboxId())->resolve()->activeActorsOfType(User::class);

        return array_map(fn (ActorReference $user) => $user->id, $users);
    }

    /**
     * @return list<string>
     */
    private function userIds(ClientUpdate $fact): array
    {
        if (! $this->isInboxScopedFact($fact)) {
            return $this->recipients->userIds();
        }

        return $this->inboxUserIds($fact);
    }

    /** @phpstan-assert-if-true ListSubjectFact $fact */
    private function isListSubjectFact(ClientUpdate $fact): bool
    {
        return $fact instanceof ListSubjectFact;
    }

    /** @phpstan-assert-if-true LiveValueChanged $fact */
    private function isLiveValueChanged(ClientUpdate $fact): bool
    {
        return $fact instanceof LiveValueChanged;
    }

    /** @phpstan-assert-if-true InboxScopedFact $fact */
    private function isInboxScopedFact(ClientUpdate $fact): bool
    {
        return $fact instanceof InboxScopedFact;
    }

    /** @phpstan-assert-if-true RunChanged $fact */
    private static function isRunUpdate(ClientUpdate $fact): bool
    {
        return $fact instanceof RunChanged;
    }

    private static function isActivityUpdate(ClientUpdate $fact): bool
    {
        return $fact instanceof AgentActivityUpdate;
    }

    /**
     * Inertia's broadcast payload for the props a change hands over by value; none when the page reads them again.
     *
     * @return array<string, mixed>
     */
    private function payloadOf(LiveValueChanged $fact): array
    {
        $props = $fact->deliveredProps();

        if ($props === []) {
            return [];
        }

        return $this->inertia->broadcastProps($props);
    }
}
