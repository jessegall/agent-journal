<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChatQuestionAnswer;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Data\CreateChatQuestionAnswerData;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Answers a question an agent asked in a chat, and writes the answer in the chat so the agent goes on with it.
 */
final readonly class CreateChatQuestionAnswerCommand extends ChatCommand implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        #[Target(Inbox::class)]
        public string $inboxId,
        public string $questionId,
        public CreateChatQuestionAnswerData $data,
    ) {}
}
