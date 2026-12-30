<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Records\RecordReference;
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
        $this->deliver($inboxId, [$notice], $body);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sendTogether(string $inboxId, array $notices): void
    {
        $lines = array_map(static fn (RecordNotice $notice): string => $notice->line, $notices);

        $this->deliver($inboxId, $notices, implode("\n", array_unique($lines)));
    }

    /**
     * Writes the words in the chat, or starts each agent with its notice when no domain writes them.
     *
     * @param  string  $inboxId
     * @param  list<RecordNotice>  $notices
     * @param  string  $body
     */
    private function deliver(string $inboxId, array $notices, string $body): void
    {
        $writers = $this->journal->extensions()->implementing(RecordReplyWriter::class)->make();

        foreach ($writers as $writer) {
            $records = array_map(static fn (RecordNotice $notice): RecordReference => $notice->record, $notices);

            $writer->writeReply($inboxId, $records, $body);

            return;
        }

        foreach ($notices as $notice) {
            $data = HoldAgentNoticeData::ofNotice($notice);

            $this->commands->dispatch(new StartWithNoticeCommand($notice->actorId(), $data));
        }
    }
}
