<?php

declare(strict_types=1);

namespace App\Sessions\Listeners;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Agents\Events\RunningToolChanged;
use App\Bus\Contracts\Events\Listener;
use App\Http\Data\RunningCommandData;
use App\Http\Events\RunningCommandChanged;
use App\Inboxes\Models\InboxMember;
use App\Resolvers\Inboxes\InboxMemberResolver;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Sends each change of an agent's activity line to the users who share an inbox with the agent, one message per user
 * however many inboxes they share; an agent in no inbox with a user sends nothing.
 */
final readonly class BroadcastRunningCommand implements Listener
{
    public function __construct(
        private Dispatcher $events,
        #[Resolver]
        private InboxMemberResolver $inboxMemberResolver,
    ) {}

    public function handle(RunningToolChanged $change): void
    {
        $attachedInboxIds = InboxMember::query()
            ->active()
            ->ofActor(ActorReference::forAgent($change->agentId))
            ->pluck('inbox_id')
            ->all();

        $ids = array_map(strval(...), $attachedInboxIds);
        $inboxIds = array_values($ids);

        $resolveAttachedTo = $this->inboxMemberResolver->attachedTo($inboxIds, User::class)->resolve();

        $userIds = array_map(
            fn (ActorReference $user) => $user->id,
            $resolveAttachedTo,
        );

        if ($userIds === []) {
            return;
        }

        $this->events->dispatch(new RunningCommandChanged($userIds, RunningCommandData::from($change)));
    }
}
