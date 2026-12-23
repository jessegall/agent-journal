<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\ReadShownMessages;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Contracts\InboxesApi;

#[Handles(ReadShownMessagesCommand::class)]
final readonly class ReadShownMessagesHandler extends CommandHandler
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Reads the messages, each at the version that was shown.
     */
    public function handle(ReadShownMessagesCommand $command): void
    {
        $this->inboxes->read($command->inboxIds, $command->versions);
    }
}
