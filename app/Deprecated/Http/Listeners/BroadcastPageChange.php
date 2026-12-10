<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Listeners;

use App\Deprecated\Access\Models\User;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Bus\Contracts\Events\Listener;
use App\Deprecated\Http\Contracts\ListAudience;
use App\Deprecated\Http\Contracts\ListSubjectFact;
use App\Deprecated\Http\Events\AgentActivityChanged;
use App\Deprecated\Http\Events\LiveValueInvalidated;
use App\Deprecated\Http\Events\RunOutputChanged;
use App\Deprecated\Http\Navigation\Contracts\AgentActivityUpdate;
use App\Deprecated\Http\Navigation\Contracts\ClientUpdate;
use App\Deprecated\Http\Navigation\Contracts\LiveValueChanged;
use App\Deprecated\Http\Navigation\Support\Contracts\Events\InboxScopedFact;
use App\Messages\Contracts\AdmittedAudience;
use App\Deprecated\Processes\Events\RunChanged;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use App\Deprecated\Support\IdList;
use Generator;
use Inertia\ResponseFactory;
use Psr\Log\LoggerInterface;

/**
 * Turns each committed fact that changes what a page shows into the events of exactly what it changed, for the users
 * Access allows: its lists, its live value, its run or the agents' activity. The producers raise their facts after
 * commit and know nothing of the browser.
 *
 * @deprecated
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
        $this->log->info('A page fact was committed.', ['fact' => $fact::class, 'users' => count($userIds)]);

        if (! IdList::hasAny($userIds)) {
            return;
        }

        foreach ($this->usersByListEvent($fact, $userIds) as $eventName => $users) {
            yield new LiveValueInvalidated($eventName, $users);
        }

        if ($this->isLiveValueChanged($fact)) {
            yield new LiveValueInvalidated($fact->eventName(), $userIds, $this->payloadOf($fact));

            return;
        }

        if (self::isRunUpdate($fact)) {
            yield new RunOutputChanged($fact->runId, $userIds);
        }

        if (self::isActivityUpdate($fact)) {
            yield new AgentActivityChanged($userIds);
        }
    }

    /**
     * The users admitted to each list event the fact changed: a user admitted to several lists the fact changed
     * under one event name is named once. A fact that names no list changes none.
     *
     * @param  list<string>  $userIds
     * @return array<string, list<string>>
     */
    private function usersByListEvent(ClientUpdate $fact, array $userIds): array
    {
        if (! $this->isListSubjectFact($fact)) {
            return [];
        }

        $usersByEvent = [];

        foreach ($fact->listSubjects() as $subject) {
            foreach ($this->lists->admittedTo($subject, $userIds) as $userId) {
                $usersByEvent[$subject->eventName()][$userId] = $userId;
            }
        }

        return array_map(array_values(...), $usersByEvent);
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

    /**
     * @phpstan-assert-if-true ListSubjectFact $fact
     */
    private function isListSubjectFact(ClientUpdate $fact): bool
    {
        return $fact instanceof ListSubjectFact;
    }

    /**
     * @phpstan-assert-if-true LiveValueChanged $fact
     */
    private function isLiveValueChanged(ClientUpdate $fact): bool
    {
        return $fact instanceof LiveValueChanged;
    }

    /**
     * @phpstan-assert-if-true InboxScopedFact $fact
     */
    private function isInboxScopedFact(ClientUpdate $fact): bool
    {
        return $fact instanceof InboxScopedFact;
    }

    /**
     * @phpstan-assert-if-true RunChanged $fact
     */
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
