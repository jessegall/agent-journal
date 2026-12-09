<?php

declare(strict_types=1);

namespace App\Http\Listeners;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Bus\Contracts\Events\Listener;
use App\Http\Events\AgentActivityChanged;
use App\Http\Events\LiveValueInvalidated;
use App\Http\Events\PageChanged;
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
 * Turns each committed fact that changes what a page shows into one page change for the users Access allows. The
 * producers raise their facts after commit and know nothing of the browser.
 */
final readonly class BroadcastPageChange implements Listener
{
    public function __construct(
        private AdmittedAudience $recipients,
        private LoggerInterface $log,
        private ResponseFactory $inertia,
    ) {}

    public function handle(ClientUpdate $fact): Generator
    {
        $userIds = $this->userIds($fact);

        $userCount = count($userIds);
        $this->log->info('A page fact was committed.', ['fact' => $fact::class, 'users' => $userCount]);

        if (! IdList::hasAny($userIds)) {
            return;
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

            return;
        }

        yield new PageChanged($userIds);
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
