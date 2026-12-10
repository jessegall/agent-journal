<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Deprecated\Bus\Attributes\Listeners\InCommandTransaction;
use App\Deprecated\Bus\Contracts\TransactionResultListener;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use App\Messages\Events\MessageRead;
use Domain\Chat\Commands\ReloadChatMessage\ReloadChatMessageCommand;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Generator;
use PhpOption\Option;

/**
 * @deprecated
 */
#[InCommandTransaction]

/**
 * Once a member reads a message for the first time, its chat entry is read again, so the sender sees it read.
 */
final readonly class ReloadMessageRead implements TransactionResultListener
{
    /**
     * @param  ChatResolver<Option<Chat>>  $chat
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private ChatResolver $chat,

    ) {}

    /**
     * @return Generator<int, ReloadChatMessageCommand, mixed, void>
     */
    public function handle(MessageRead $event): Generator
    {
        $chat = $this->chat->byId($event->inboxId)->resolve();
        $entry = $chat->flatMap(static fn (Chat $held) => $held->entryOfMessage($event->messageId));

        if ($entry->isEmpty()) {
            return;
        }

        $message = $entry->get();

        yield new ReloadChatMessageCommand($message->inbox_id, $message->id);
    }
}
