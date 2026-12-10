<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Agents\Events\RunningToolChanged;
use App\Deprecated\Bus\Contracts\Events\Listener;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Inboxes\Models\Inbox;
use Domain\Chat\Events\ChatCommandChanged;
use Generator;
use Illuminate\Support\Collection;

/**
 * Each change of an agent's activity line changes the running command of every chat the agent is in, so those chats'
 * members read it again.
 *
 * @deprecated
 */
final readonly class BroadcastChatCommand implements Listener
{
    /**
     * @param  InboxResolver<Collection<int, Inbox>>  $inboxes
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private InboxResolver $inboxes,

    ) {}

    public function handle(RunningToolChanged $change): Generator
    {
        foreach ($this->inboxes->attachedTo($change->agent())->resolve() as $inbox) {
            yield new ChatCommandChanged($inbox->id);
        }
    }
}
