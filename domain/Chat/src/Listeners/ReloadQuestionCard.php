<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Chat\Models\ChatMessage;
use Domain\Chat\Resolvers\ChatMessageResolver;
use Domain\Questions\Events\QuestionAnswered;

/**
 * Once an answer is committed, the question's card keeps its place and is read again, with the answer.
 */
#[InCommandTransaction]
final readonly class ReloadQuestionCard implements Listener
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ChatMessageResolver $message,

    ) {}

    public function handle(QuestionAnswered $event): void
    {
        $card = $this->message->forQuestion($event->questionId)->optional()->resolve();
        $card->forAll(static fn (ChatMessage $question) => $question->reload());
    }
}
