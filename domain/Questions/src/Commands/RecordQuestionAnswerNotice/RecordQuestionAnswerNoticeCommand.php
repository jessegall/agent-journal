<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\RecordQuestionAnswerNotice;

use App\Bus\Attributes\HandledBy;
use Domain\Questions\QuestionCommand;

/**
 * Writes the notice that notifies an asking agent its question was answered; only the answer runs it.
 *
 * @extends QuestionCommand<null>
 */
#[HandledBy(RecordQuestionAnswerNoticeHandler::class)]
final readonly class RecordQuestionAnswerNoticeCommand extends QuestionCommand
{
    public function __construct(public string $questionId) {}
}
