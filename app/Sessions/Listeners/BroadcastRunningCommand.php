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
use Generator;

/**
 * Sends each change of an agent's activity line to the users who share an inbox with the agent, one message per user
 * however many inboxes they share; an agent in no inbox with a user sends nothing.
 */
final readonly class BroadcastRunningCommand implements Listener
{
    public function handle(RunningToolChanged $change): Generator
    {
        $userIds = $this->watchingUserIds($change);

        if (! $this->hasUserIds($userIds)) {
            return;
        }

        $running = RunningCommandData::from($change);

        yield new RunningCommandChanged($userIds, $running);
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

    /**
     * @param  array<array-key, mixed>  $userIds
     *
     * @phpstan-assert-if-true !array{} $userIds
     */
    private function hasUserIds(array $userIds): bool
    {
        return ! ($userIds === []);
    }
}
