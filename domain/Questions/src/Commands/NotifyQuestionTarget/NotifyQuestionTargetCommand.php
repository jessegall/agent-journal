<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\NotifyQuestionTarget;

use Domain\Questions\QuestionCommand;

/**
 * Notifies the actor a question was asked of, once; only the ask runs it.
 *
 * @extends QuestionCommand<null>
 */
final readonly class NotifyQuestionTargetCommand extends QuestionCommand
{
    public function __construct(public string $questionId) {}
}
