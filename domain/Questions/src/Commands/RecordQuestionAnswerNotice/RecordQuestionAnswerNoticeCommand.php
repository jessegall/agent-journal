<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\RecordQuestionAnswerNotice;

use App\Bus\Command;

/**
 * Writes the notice that notifies an asking agent its question was answered; only the answer runs it.
 *
 * @extends Command<null>
 */
final readonly class RecordQuestionAnswerNoticeCommand extends Command
{
    public function __construct(public string $questionId) {}
}
