<?php

declare(strict_types=1);

namespace App\Sessions\Listeners;

use App\Access\Models\User;
use App\Agents\Events\RunningToolChanged;
use App\Bus\Contracts\Events\Listener;
use App\Http\Data\RunningCommandData;
use App\Http\Events\RunningCommandChanged;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Generator;
use Illuminate\Support\Collection;

/**
 * Sends each change of an agent's activity line to the users who share an inbox with the agent, one message per user
 * however many inboxes they share; an agent in no inbox with a user sends nothing.
 */
final readonly class BroadcastRunningCommand implements Listener
{
    /**
     * @param  InboxResolver<Collection<int, Inbox>>  $inboxes
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Load('activeMembers'), Scoped(InboxResolver::ATTACHED_TO, 'agent')]
        private InboxResolver $inboxes,

    ) {}

    public function handle(RunningToolChanged $change): Generator
    {
        $userIds = $this->watchingUserIds();

        if (! $this->hasUserIds($userIds)) {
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
    private function watchingUserIds(): array
    {
        $inboxes = $this->inboxes->resolve();
        $users = $inboxes->flatMap(static fn (Inbox $inbox) => $inbox->activeActorsOfType(User::class));
        $byId = [];

        foreach ($users as $user) {
            $byId[$user->id] = $user->id;
        }

        return array_keys($byId);
    }

    /**
     * @param  array<array-key, mixed>  $ids
     *
     * @phpstan-assert-if-true !array{} $ids
     */
    private function hasUserIds(array $ids): bool
    {
        return $ids !== [];
    }
}
