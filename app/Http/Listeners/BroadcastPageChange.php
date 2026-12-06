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
use App\Resolvers\Inboxes\InboxMemberResolver;
use App\Scripts\Events\ScriptTestProgressed;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Contracts\Events\Dispatcher;
use Psr\Log\LoggerInterface;

/**
 * Turns each committed fact that changes what a page shows into one page change for the users Access allows. The
 * producers raise their facts after commit and know nothing of the browser.
 */
final readonly class BroadcastPageChange implements Listener
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private InboxMemberResolver $member,

        // ----------[ Dependencies ]----------

        private AdmittedAudience $recipients,
        private Dispatcher $events,
        private LoggerInterface $log,

    ) {}

    public function handle(ClientUpdate $fact): void
    {
        $userIds = $this->userIds($fact);

        $this->log->info('A page fact was committed.', ['fact' => $fact::class, 'users' => count($userIds)]);

        if ($userIds === []) {
            return;
        }

        if ($fact instanceof PageDataChanged) {
            $this->events->dispatch(new LiveValueInvalidated($fact->eventName(), $userIds));

            return;
        }

        if ($fact instanceof ScriptTestProgressed) {
            $eventName = PageData::ScriptTests->eventName();
            $this->events->dispatch(new LiveValueInvalidated($eventName, $userIds));

            return;
        }

        $this->broadcastPage($fact, $userIds);
    }

    /**
     * @param  list<string>  $userIds
     */
    private function broadcastPage(ClientUpdate $fact, array $userIds): void
    {
        if ($fact instanceof RunChanged) {
            $this->events->dispatch(new RunOutputChanged($fact->runId, $userIds));
        }

        if ($fact instanceof AgentActivityUpdate) {
            $this->events->dispatch(new AgentActivityChanged($userIds));

            return;
        }

        $this->events->dispatch(new PageChanged($userIds));
    }

    /**
     * @return list<string>
     */
    private function inboxUserIds(InboxScopedFact $fact): array
    {
        $users = $this->member->attachedTo([$fact->scopedInboxId()], User::class)->resolve();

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
}
