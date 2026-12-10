<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Agents\Events\RunningToolChanged;
use App\Bus\Contracts\Events\Listener;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Chat\Events\ChatCommandChanged;
use Generator;
use Illuminate\Support\Collection;

/**
 * Each change of an agent's activity line changes the running command of every chat the agent is in, so those chats'
 * members read it again.
 */
final readonly class BroadcastChatCommand implements Listener
{
    /**
     * @param  InboxResolver<Collection<int, Inbox>>  $inboxes
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(InboxResolver::ATTACHED_TO, 'agent')]
        private InboxResolver $inboxes,

    ) {}

    public function handle(RunningToolChanged $change): Generator
    {
        foreach ($this->inboxes->resolve() as $inbox) {
            yield new ChatCommandChanged($inbox->id);
        }
    }
}
