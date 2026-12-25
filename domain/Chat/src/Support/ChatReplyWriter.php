<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\ReplyToChatMark\ReplyToChatMarkCommand;
use Domain\Chat\Data\ReplyToChatMarkData;
use Domain\Core\Agents\Contracts\RecordReplyWriter;
use Override;

/**
 * Writes what came of a record as a message in the chat that shows the record.
 */
final readonly class ChatReplyWriter implements RecordReplyWriter
{
    public function __construct(private CommandBus $commands) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function writeReply(string $inboxId, RecordReference $record, string $body): void
    {
        $this->commands->dispatch(new ReplyToChatMarkCommand($inboxId, $record, ReplyToChatMarkData::new($body)));
    }
}
