<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Deprecated\Bus\Attributes\Listeners\InCommandTransaction;
use App\Deprecated\Bus\Contracts\TransactionResultListener;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use App\Messages\Events\MessageDeliveryChanged;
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
 * Once a message's delivery moves, arriving, failing or queued again, its chat entry is read again with its ticks; it
 * writes the entry within the command that moved the delivery, as nothing is written outside a command.
 */
final readonly class ReloadMessageDelivery implements TransactionResultListener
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
    public function handle(MessageDeliveryChanged $event): Generator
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
