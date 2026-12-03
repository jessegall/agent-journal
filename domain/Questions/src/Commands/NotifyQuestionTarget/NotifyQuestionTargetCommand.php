<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\NotifyQuestionTarget;

use App\Bus\Attributes\RepeatableRead;
use App\Bus\Command;

/**
 * Notifies the actor a question was asked of, once; only the ask runs it.
 *
 * @extends Command<null>
 */
#[RepeatableRead]
final readonly class NotifyQuestionTargetCommand extends Command
{
    public function __construct(public string $questionId) {}
}
