<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Listeners;

use App\Deprecated\Access\Models\User;
use App\Agents\Events\RunningToolChanged;
use App\Deprecated\Bus\Contracts\Events\Listener;
use App\Deprecated\Http\Data\RunningCommandData;
use App\Deprecated\Http\Events\RunningCommandChanged;
use App\Inboxes\Models\Inbox;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use App\Deprecated\Support\IdList;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Generator;
use Illuminate\Support\Collection;

/**
 * Sends each change of an agent's activity line to the users who share an inbox with the agent, one message per user
 * however many inboxes they share; an agent in no inbox with a user sends nothing.
 *
 * @deprecated
 */
final readonly class BroadcastRunningCommand implements Listener
{
    /**
     * @param  InboxResolver<Collection<int, Inbox>>  $inboxes
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Load('activeMembers')]
        private InboxResolver $inboxes,

    ) {}

    public function handle(RunningToolChanged $change): Generator
    {
        $userIds = $this->watchingUserIds($change);

        if (! IdList::hasAny($userIds)) {
            return;
        }

        $running = RunningCommandData::from($change);

        yield new RunningCommandChanged($userIds, $running);
    }

    /**
     * The users who watch an inbox the agent is in, each once.
     *
     * @return list<string>
     */
    private function watchingUserIds(RunningToolChanged $change): array
    {
        $inboxes = $this->inboxes->attachedTo($change->agent())->resolve();
        $users = $inboxes->flatMap(static fn (Inbox $inbox) => $inbox->activeActorsOfType(User::class));
        $byId = [];

        foreach ($users as $user) {
            $byId[$user->id] = $user->id;
        }

        return array_keys($byId);
    }
}
