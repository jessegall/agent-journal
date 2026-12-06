<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\ReadQuestion;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Messages\Policies\MessagePolicy;
use Domain\Questions\QuestionCommand;
use Domain\Questions\Support\ShownQuestion;

/**
 * Reads a question the actor in hand asked or was asked, with its answer once there is one.
 *
 * @extends QuestionCommand<ShownQuestion>
 */
#[Authorize(MessagePolicy::class, AccessType::Read)]
final readonly class ReadQuestionCommand extends QuestionCommand
{
    public function __construct(public string $questionId) {}
}
