<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\Journal;
use Domain\Core\Agents\Commands\StartWithNotice\StartWithNoticeCommand;
use Domain\Core\Agents\Contracts;
use Domain\Core\Agents\Contracts\RecordReplyWriter;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Dto\RecordNotice;
use Override;

/**
 * Sends an agent what came of a record by the way the enabled domains have for it.
 */
final readonly class RecordReplySender implements Contracts\RecordReplySender
{
    public function __construct(private Journal $journal, private CommandBus $commands) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function send(string $inboxId, RecordNotice $notice, string $body): void
    {
        $writers = $this->journal->extensions()->implementing(RecordReplyWriter::class)->make();

        foreach ($writers as $writer) {
            $writer->writeReply($inboxId, $notice->record, $body);

            return;
        }

        $data = HoldAgentNoticeData::ofNotice($notice);

        $this->commands->dispatch(new StartWithNoticeCommand($notice->actorId(), $data));
    }
}
