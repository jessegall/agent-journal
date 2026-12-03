<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\Events\Listener;
use Domain\Chat\Commands\CreateChatMessage\CreateChatMessageCommand;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Questions\Dtos\QuestionNotificationKeys;
use Domain\Questions\Events\QuestionAsked;

/**
 * Every question asked in an inbox shows in its chat as a question card.
 */
#[InCommandTransaction]
final readonly class RecordChatQuestion implements Listener
{
    public function __construct(private CommandBus $commands) {}

    public function handle(QuestionAsked $event): void
    {
        $this->commands->run(new CreateChatMessageCommand(
            $event->inboxId,
            QuestionNotificationKeys::target(),
            $event->questionId,
            ChatMessageType::Question,
        ));
    }
}
