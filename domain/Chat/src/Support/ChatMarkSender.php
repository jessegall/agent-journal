<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Commands\MarkAndDockRecord\MarkAndDockRecordCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Container\Attributes\Scoped;

/**
 * Sends marks to the chat they belong in while that chat still exists.
 */
#[Scoped]
final readonly class ChatMarkSender
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Writes the mark if the chat is still present.
     */
    public function send(CreateChatMarkCommand|MarkAndDockRecordCommand $command): void
    {
        try {
            $this->commands->dispatch($command);
        } catch (ModelNotFoundException $missing) {
            if ($missing->getModel() !== Inbox::class || $missing->getIds() !== [$command->inboxId]) {
                throw $missing;
            }
        }
    }
}
