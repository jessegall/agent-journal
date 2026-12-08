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
use Generator;
use Psr\Log\LoggerInterface;

/**
 * Turns each committed fact that changes what a page shows into one page change for the users Access allows. The
 * producers raise their facts after commit and know nothing of the browser.
 */
final readonly class BroadcastPageChange implements Listener
{
    public function __construct(
        // ----------[ Dependencies ]----------

        private AdmittedAudience $recipients,
        private LoggerInterface $log,

    ) {}

    public function handle(ClientUpdate $fact): Generator
    {
        $userIds = $this->userIds($fact);

        $userCount = count($userIds);
        $this->log->info('A page fact was committed.', ['fact' => $fact::class, 'users' => $userCount]);

        if (! self::hasAudience($userIds)) {
            return;
        }

        yield from $this->pageFactsOf($fact, $userIds);
    }

    /**
     * The facts that notify the users' open pages to read their data again.
     *
     * @param  list<string>  $userIds
     * @return list<LiveValueInvalidated|RunOutputChanged|AgentActivityChanged|PageChanged>
     */
    private function pageFactsOf(ClientUpdate $fact, array $userIds): array
    {
        if ($this->isLiveValueChanged($fact)) {
            return [new LiveValueInvalidated($fact->eventName(), $userIds)];
        }

        $facts = [];

        if (self::isRunUpdate($fact)) {
            $facts[] = new RunOutputChanged($fact->runId, $userIds);
        }

        $facts[] = self::pageChangeOf($fact, $userIds);

        return $facts;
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

    /** @param list<string> $userIds */
    private static function hasAudience(array $userIds): bool
    {
        return $userIds !== [];
    }

    /** @phpstan-assert-if-true RunChanged $fact */
    private static function isRunUpdate(ClientUpdate $fact): bool
    {
        return $fact instanceof RunChanged;
    }

    /**
     * The fact that tells the users' pages: an agent's activity, or any other change of what they show.
     *
     * @param  list<string>  $userIds
     */
    private static function pageChangeOf(ClientUpdate $fact, array $userIds): AgentActivityChanged|PageChanged
    {
        if (self::isActivityUpdate($fact)) {
            return new AgentActivityChanged($userIds);
        }

        return new PageChanged($userIds);
    }

    private static function isActivityUpdate(ClientUpdate $fact): bool
    {
        return $fact instanceof AgentActivityUpdate;
    }
}
