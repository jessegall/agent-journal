<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Chat\Commands\ReplyToChatMark\ReplyToChatMarkCommand;
use Domain\Chat\Data\ReplyToChatMarkData;
use Domain\Core\Agents\Contracts\RecordReplyWriter;
use Override;

/**
 * Writes what came of records as a message in the chat that shows them.
 */
final readonly class ChatReplyWriter implements RecordReplyWriter
{
    public function __construct(private CommandBus $commands) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function writeReply(string $inboxId, array $records, string $body): void
    {
        $this->commands->dispatch(new ReplyToChatMarkCommand($inboxId, $records, ReplyToChatMarkData::new($body)));
    }
}
