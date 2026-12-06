<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\NotifyQuestionTarget;

use App\Notifications\Contracts\NotificationDelivery;
use App\Notifications\Dtos\NotificationTarget;
use App\Notifications\Enums\NotificationSourceType;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Questions\Commands\Support\QuestionCommandHandler;
use Domain\Questions\Dtos\QuestionNotificationKeys;
use Domain\Questions\Models\Question;
use Domain\Questions\Resolvers\QuestionResolver;

/**
 * The question becomes one notification for its target alone.
 */
final readonly class NotifyQuestionTargetHandler extends QuestionCommandHandler
{
    public function __construct(
        private NotificationDelivery $delivery,
        #[Resolver]
        private QuestionResolver $questionResolver,
    ) {}

    public function handle(NotifyQuestionTargetCommand $command): void
    {
        $question = $this->questionResolver->oneById($command->questionId)->resolve();
        $occurrenceKey = QuestionNotificationKeys::occurrenceKey($command->questionId);
        $target = new NotificationTarget(QuestionNotificationKeys::target(), $command->questionId);

        $this->delivery->deliver($occurrenceKey, NotificationSourceType::Question, $target, [$question->target]);
    }
}
