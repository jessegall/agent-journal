<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Deprecated\Bus\Attributes\Listeners\InCommandTransaction;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\Contracts\Events\Listener;
use App\Deprecated\Support\Data\RecordIdentity;
use Domain\Chat\Commands\CreateChatMessage\CreateChatMessageCommand;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Questions\Dtos\QuestionNotificationKey;
use Domain\Questions\Events\QuestionRequested;

/**
 * Every question asked in an inbox shows in its chat as a question card.
 *
 * @deprecated
 */
#[InCommandTransaction]
final readonly class RecordChatQuestion implements Listener
{
    public function __construct(private CommandBus $commands) {}

    public function handle(QuestionRequested $event): void
    {
        $source = new RecordIdentity(QuestionNotificationKey::target(), $event->questionId);

        $this->commands->run(new CreateChatMessageCommand($event->inboxId, $source, $event->sender, ChatMessageType::Question));
    }
}
