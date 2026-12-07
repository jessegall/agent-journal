<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\TransactionResultListener;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use Domain\Chat\Commands\ReloadChatMessage\ReloadChatMessageCommand;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Questions\Events\QuestionAnswered;
use Generator;
use PhpOption\Option;

#[InCommandTransaction]

/**
 * Once an answer is committed, the question's card keeps its place and is read again, with the answer.
 */
final readonly class ReloadQuestionCard implements TransactionResultListener
{
    /**
     * @param  ChatResolver<Option<Chat>>  $chat
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind('inboxId')]
        private ChatResolver $chat,

    ) {}

    /**
     * @return Generator<int, ReloadChatMessageCommand, mixed, void>
     */
    public function handle(QuestionAnswered $event): Generator
    {
        $chat = $this->chat->resolve();
        $entry = $chat->flatMap(static fn (Chat $held) => $held->entryOfQuestion($event->questionId));

        if ($entry->isEmpty()) {
            return;
        }

        $message = $entry->get();

        yield new ReloadChatMessageCommand($message->inbox_id, $message->id);
    }
}
