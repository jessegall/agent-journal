<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\ReadQuestion;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Inboxes\Policies\InboxPolicy;
use Domain\Questions\QuestionCommand;
use Domain\Questions\Support\ShownQuestion;

/**
 * Reads a question the actor in hand asked or was asked, with its answer once there is one.
 *
 * @extends QuestionCommand<ShownQuestion>
 */
#[HandledBy(ReadQuestionHandler::class)]
#[Authorize(InboxPolicy::class, AccessType::ReadMessages)]
final readonly class ReadQuestionCommand extends QuestionCommand
{
    public function __construct(public string $questionId) {}
}
