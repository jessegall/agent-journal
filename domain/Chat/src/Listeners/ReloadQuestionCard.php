<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Chat\Models\ChatMessage;
use Domain\Chat\Resolvers\ChatMessageResolver;
use Domain\Questions\Events\QuestionAnswered;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(ChatMessage::class, new PredicateScope('forQuestion', new Bind('questionId')))]

// ----------[ Attributes ]----------

#[InCommandTransaction]

/**
 * Once an answer is committed, the question's card keeps its place and is read again, with the answer.
 */
final readonly class ReloadQuestionCard implements Listener
{
    /**
     * @param  ChatMessageResolver<Option<ChatMessage>>  $message
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private ChatMessageResolver $message,

    ) {}

    public function handle(QuestionAnswered $event): void
    {
        $card = $this->message->resolve();
        $card->forAll(static fn (ChatMessage $question) => $question->reload());
    }
}
