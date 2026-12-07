<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use Domain\Chat\Models\Chat;
use Domain\Chat\Models\ChatMessage;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Questions\Events\QuestionAnswered;
use PhpOption\Option;

// ----------[ Attributes ]----------

#[InCommandTransaction]

/**
 * Once an answer is committed, the question's card keeps its place and is read again, with the answer.
 */
final readonly class ReloadQuestionCard implements Listener
{
    /**
     * @param  ChatResolver<Option<Chat>>  $chat
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind('inboxId')]
        private ChatResolver $chat,

    ) {}

    public function handle(QuestionAnswered $event): void
    {
        $chat = $this->chat->resolve();
        $entry = $chat->flatMap(static fn (Chat $held) => $held->entryOfQuestion($event->questionId));
        $entry->forAll(static fn (ChatMessage $question) => $question->reload());
    }
}
