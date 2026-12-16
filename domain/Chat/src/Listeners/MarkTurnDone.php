<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\DisplayOnly;
use App\Engine\Sessions\DriverRunStore;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Events\TurnReplyWritten;
use PhpOption\Some;

/**
 * Marks an agent's turn done once the reply it ended with is written in the chat its run worked in, so the mark
 * follows that reply and no message the agent merely sent elsewhere.
 */
final readonly class MarkTurnDone implements DisplayOnly
{
    public function __construct(
        private CurrentActor $current,
        private CommandBus $commands,
        private DriverRunStore $runs,
    ) {}

    /**
     * Creates one done mark after the reply a turn ended with, in the chat its run worked in, unless the run was asked
     * to stop; a reply heard again writes no second one.
     */
    public function handle(TurnReplyWritten $written): void
    {
        $isRunOfChat = $written->origin->subject === InboxSubject::of($written->inboxId);
        $occurrence = "reply/{$written->messageId}";

        $isDone = $isRunOfChat
            && $this->runs->isUnstoppedRun($written->origin)
            && ChatMark::query()->inInbox($written->inboxId)->ofToolCall($occurrence)->doesntExist();

        if ($isDone) {
            $data = CreateChatMarkData::from(['type' => ChatMarkType::Done]);
            $command = new CreateChatMarkCommand($written->inboxId, $data, new Some($occurrence));

            $this->current->actingAs($written->origin->actorId, fn (): mixed => $this->commands->dispatch($command));
        }
    }
}
