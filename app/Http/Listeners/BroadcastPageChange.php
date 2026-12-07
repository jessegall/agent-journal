<?php

declare(strict_types=1);

namespace App\Http\Listeners;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Bus\Contracts\Events\Listener;
use App\Http\Enums\PageData;
use App\Http\Events\AgentActivityChanged;
use App\Http\Events\LiveValueInvalidated;
use App\Http\Events\PageChanged;
use App\Http\Events\PageDataChanged;
use App\Http\Events\RunOutputChanged;
use App\Http\Navigation\Contracts\AgentActivityUpdate;
use App\Http\Navigation\Contracts\ClientUpdate;
use App\Http\Navigation\Support\Contracts\Events\InboxScopedFact;
use App\Messages\Contracts\AdmittedAudience;
use App\Processes\Events\RunChanged;
use App\Resolvers\Inboxes\InboxResolver;
use App\Scripts\Events\ScriptTestProgressed;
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

        $this->log->info('A page fact was committed.', ['fact' => $fact::class, 'users' => count($userIds)]);

        if ($userIds === []) {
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
        if ($fact instanceof PageDataChanged || $fact instanceof ScriptTestProgressed) {
            return [new LiveValueInvalidated($this->liveEventName($fact), $userIds)];
        }

        $runFacts = $fact instanceof RunChanged ? [new RunOutputChanged($fact->runId, $userIds)] : [];
        $pageFact = $fact instanceof AgentActivityUpdate ? new AgentActivityChanged($userIds) : new PageChanged($userIds);

        return [...$runFacts, $pageFact];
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
        if (! $fact instanceof InboxScopedFact) {
            return $this->recipients->userIds();
        }

        return $this->inboxUserIds($fact);
    }

    private function liveEventName(PageDataChanged|ScriptTestProgressed $fact): string
    {
        if ($fact instanceof PageDataChanged) {
            return $fact->eventName();
        }

        return PageData::ScriptTests->eventName();
    }
}
