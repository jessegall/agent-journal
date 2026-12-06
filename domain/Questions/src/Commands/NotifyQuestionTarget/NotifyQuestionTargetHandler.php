<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\NotifyQuestionTarget;

use App\Notifications\Contracts\NotificationDelivery;
use App\Notifications\Dtos\NotificationTarget;
use App\Notifications\Enums\NotificationSourceType;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Domain\Questions\Commands\Support\QuestionCommandHandler;
use Domain\Questions\Dtos\QuestionNotificationKey;
use Domain\Questions\Models\Question;
use Domain\Questions\Resolvers\QuestionResolver;

// ----------[ Resolver Scopes ]----------

#[Scoped(Question::class, [
    new IdScope(new EntryValue('command.questionId')),
])]

// ----------[ Class ]----------

/**
 * The question becomes one notification for its target alone.
 */
final readonly class NotifyQuestionTargetHandler extends QuestionCommandHandler
{
    /**
     * @param  QuestionResolver<Question>  $question
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE)]
        private QuestionResolver $question,

        // ----------[ Dependencies ]----------

        private NotificationDelivery $delivery,

    ) {}

    public function handle(NotifyQuestionTargetCommand $command): void
    {
        $question = $this->question->resolve();
        $occurrenceKey = QuestionNotificationKey::occurrenceKey($command->questionId);
        $target = new NotificationTarget(QuestionNotificationKey::target(), $command->questionId);

        $this->delivery->deliver($occurrenceKey, NotificationSourceType::Question, $target, [$question->target]);
    }
}
