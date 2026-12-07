<?php

declare(strict_types=1);

namespace App\Sessions\Listeners;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Agents\Events\RunningToolChanged;
use App\Bus\Contracts\Events\Listener;
use App\Http\Data\RunningCommandData;
use App\Http\Events\RunningCommandChanged;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Sends each change of an agent's activity line to the users who share an inbox with the agent, one message per user
 * however many inboxes they share; an agent in no inbox with a user sends nothing.
 */
final readonly class BroadcastRunningCommand implements Listener
{
    public function __construct(

        // ----------[ Resolvers ]----------


        // ----------[ Dependencies ]----------

        private Dispatcher $events,

    ) {}

    public function handle(RunningToolChanged $change): void
    {
        $agent = ActorReference::forAgent($change->agentId);
        $inboxes = InboxResolver::attachedTo($agent)->many()->resolve();
        $users = $inboxes->flatMap(static fn (Inbox $inbox) => $inbox->activeActorsOfType(User::class));
        $userIds = array_values(array_unique($users->map(static fn (ActorReference $user) => $user->id)->all()));

        if ($userIds === []) {
            return;
        }

        $this->events->dispatch(new RunningCommandChanged($userIds, RunningCommandData::from($change)));
    }
}
