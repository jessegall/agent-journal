<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\DeliverQuestion;

use App\Bus\Attributes\Atomic;
use App\Notifications\Commands\DeliverNotification\DeliverNotificationCommand;
use App\Notifications\Enums\NotificationSourceType;
use App\Support\Data\RecordIdentity;
use Domain\Questions\Commands\Support\QuestionCommandHandler;
use Domain\Questions\Contracts\QuestionTargetHandler;
use Domain\Questions\Dtos\QuestionNotificationKey;
use Domain\Questions\Models\Question;
use Domain\Questions\Resolvers\QuestionResolver;
use Generator;

/**
 * The question becomes one notification for its target alone.
 *
 * @deprecated
 */
#[Atomic]
final readonly class DeliverQuestionHandler extends QuestionCommandHandler implements QuestionTargetHandler
{
    /**
     * @param  QuestionResolver<Question>  $question
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private QuestionResolver $question,

    ) {}

    /**
     * @return Generator<int, DeliverNotificationCommand, mixed, void>
     */
    public function handle(DeliverQuestionCommand $command): Generator
    {
        $question = $this->question->byId($command->questionId)->resolve();

        $questionId = $command->questionId;

        $occurrenceKey = QuestionNotificationKey::occurrenceKey($questionId);
        $targetKey = QuestionNotificationKey::target();

        yield new DeliverNotificationCommand(
            source: NotificationSourceType::Question,
            occurrenceKey: $occurrenceKey,
            target: new RecordIdentity($targetKey, $questionId),
            recipients: [$question->target],
        );
    }
}
