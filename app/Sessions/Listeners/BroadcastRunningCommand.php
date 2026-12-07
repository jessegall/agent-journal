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
        $userIds = $this->watchingUserIds($change);

        if ($userIds === []) {
            return;
        }

        $running = RunningCommandData::from($change);
        $this->events->dispatch(new RunningCommandChanged($userIds, $running));
    }

    /**
     * The users who watch a chat the agent is in, each once.
     *
     * @return list<string>
     */
    private function watchingUserIds(RunningToolChanged $change): array
    {
        $agent = ActorReference::forAgent($change->agentId);
        $inboxes = InboxResolver::attachedTo($agent)->many()->resolve();
        $users = $inboxes->flatMap(static fn (Inbox $inbox) => $inbox->activeActorsOfType(User::class));
        $byId = [];

        foreach ($users as $user) {
            $byId[$user->id] = $user->id;
        }

        return array_keys($byId);
    }
}
