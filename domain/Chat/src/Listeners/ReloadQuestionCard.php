<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use Domain\Chat\Resolvers\ChatMessageResolver;
use Domain\Questions\Events\QuestionAnswered;

/**
 * Once an answer is committed, the question's card keeps its place and is read again, with the answer.
 */
#[InCommandTransaction]
final readonly class ReloadQuestionCard implements Listener
{
    public function handle(QuestionAnswered $event): void
    {
        if (! $card = ChatMessageResolver::forQuestion($event->questionId)->optional()->resolve()->getOrElse(null)) {
            return;
        }

        $card->reload();
    }
}
