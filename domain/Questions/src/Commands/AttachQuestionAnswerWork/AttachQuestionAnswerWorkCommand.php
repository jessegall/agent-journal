<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\AttachQuestionAnswerWork;

use App\Bus\Attributes\RepeatableRead;
use App\Bus\Command;

/**
 * Puts the answer on the asking agent's running stacks, so it stays pending there until the agent reads it; only the
 * answer runs it.
 *
 * @extends Command<null>
 */
#[RepeatableRead]
final readonly class AttachQuestionAnswerWorkCommand extends Command
{
    public function __construct(public string $questionId) {}
}
