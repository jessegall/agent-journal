<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\DeliverQuestion;

use App\Notifications\Contracts\NotificationDelivery;
use App\Notifications\Dtos\NotificationTarget;
use App\Notifications\Enums\NotificationSourceType;
use Domain\Questions\Commands\Support\QuestionCommandHandler;
use Domain\Questions\Contracts\QuestionTargetHandler;
use Domain\Questions\Dtos\QuestionNotificationKey;
use Domain\Questions\Models\Question;
use Domain\Questions\Resolvers\QuestionResolver;

/**
 * The question becomes one notification for its target alone.
 */
final readonly class DeliverQuestionHandler extends QuestionCommandHandler implements QuestionTargetHandler
{
    /**
     * @param  QuestionResolver<Question>  $question
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private QuestionResolver $question,

        // ----------[ Dependencies ]----------

        private NotificationDelivery $delivery,

    ) {}

    public function handle(DeliverQuestionCommand $command): void
    {
        $question = $this->question->resolve();

        $questionId = $command->questionId;

        $occurrenceKey = QuestionNotificationKey::occurrenceKey($questionId);
        $target = new NotificationTarget(QuestionNotificationKey::target(), $questionId);

        $this->delivery->deliver($occurrenceKey, NotificationSourceType::Question, $target, [$question->target]);
    }
}
