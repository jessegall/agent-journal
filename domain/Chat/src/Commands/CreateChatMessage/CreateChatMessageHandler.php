<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChatMessage;

use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use App\Deprecated\Support\ServerClock;
use App\Messages\Exceptions\InboxUnavailable;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Models\Chat;
use Domain\Chat\Models\ChatMessage;
use Domain\Chat\Resolvers\ChatResolver;
use PhpOption\Option;

/**
 * Records a record in the inbox's chat once: the entry it has already is answered, and a new one goes after the
 * chat's latest entry under the chat's lock. A record that already shows in another chat is refused.
 *
 * @deprecated
 */
final readonly class CreateChatMessageHandler extends ChatCommandHandler
{
    /**
     * @param  ChatResolver<Chat>  $chat
     * @param  ChatResolver<Option<Chat>>  $holder
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ChatResolver $chat,

        #[Optional]
        private ChatResolver $holder,

        // ----------[ Dependencies ]----------

        private ServerClock $clock,

    ) {}

    /**
     * @throws InboxUnavailable
     */
    public function handle(CreateChatMessageCommand $command): ChatMessage
    {
        $chat = $this->chat->forInbox($command->inboxId)->resolve();

        $source = $command->source;

        $holder = $this->holder->showingSource($command->source)->resolve();

        if ($holder->isDefined()) {
            return $this->recorded($holder->get(), $command);
        }

        $now = $this->clock->now();

        return $chat->createChatMessage(
            $source,
            $command->type,
            $command->author,
            $now,
            $chat->newestEntry(),
        );
    }

    /**
     * The entry the source has already, refused when it shows in another chat.
     *
     * @throws InboxUnavailable
     */
    private function recorded(Chat $holder, CreateChatMessageCommand $command): ChatMessage
    {
        $entry = $holder->entryOfSource($command->source)->get();
        $entry->assertInInbox($command->inboxId);

        return $entry;
    }
}
