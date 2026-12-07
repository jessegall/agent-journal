<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\DeliverQuestion;

use App\Bus\Attributes\HandledBy;
use Domain\Questions\QuestionCommand;

/**
 * Notifies the actor a question was asked of, once; only the ask runs it.
 *
 * @extends QuestionCommand<null>
 */
#[HandledBy(DeliverQuestionHandler::class)]
final readonly class DeliverQuestionCommand extends QuestionCommand
{
    public function __construct(public string $questionId) {}
}
