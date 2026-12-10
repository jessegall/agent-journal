<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\LeaveDepartingChats;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Inboxes\Commands\RemoveInboxMembers\RemoveInboxMembersCommand;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Generator;
use Illuminate\Support\Collection;

/**
 * Leaves each chat the actor is attached to, editor chats and named ones too, as a leave does, in id order.
 *
 * @deprecated
 */
#[Atomic]
final readonly class LeaveDepartingChatsHandler extends ChatCommandHandler
{
    /**
     * @param  ChatResolver<Collection<int, Chat>>  $chats
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private ChatResolver $chats,

    ) {}

    /**
     * @return Generator<int, RemoveInboxMembersCommand, null, void>
     */
    public function handle(LeaveDepartingChatsCommand $command): Generator
    {
        $actor = $command->departingActor;

        foreach ($this->chats->attachedTo($command->departingActor)->resolve()->sortBy('id') as $chat) {
            yield new RemoveInboxMembersCommand($chat->id, [$actor]);
        }
    }
}
