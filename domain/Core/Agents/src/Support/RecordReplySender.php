<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts;
use Domain\Core\Agents\Contracts\RecordReplyWriter;
use Domain\Core\Agents\Dto\RecordNotice;
use Domain\Core\Agents\Events\RecordReplyUnwritten;
use Illuminate\Contracts\Events\Dispatcher;
use Override;

/**
 * Sends an agent what came of a record by the way the enabled domains have for it.
 */
final readonly class RecordReplySender implements Contracts\RecordReplySender
{
    public function __construct(private Journal $journal, private Dispatcher $events) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function send(string $inboxId, RecordNotice $notice, string $body): void
    {
        $this->deliver($inboxId, [$notice], [new RecordNotice($notice->actorId(), $notice->record, $body)]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sendTogether(string $inboxId, array $notices): void
    {
        $this->deliver($inboxId, $notices, $notices);
    }

    /**
     * Writes the replies in the chat, and starts each agent with its notice when no chat shows its record.
     *
     * @param  string  $inboxId
     * @param  list<RecordNotice>  $notices  what each agent is told when nothing shows its record
     * @param  list<RecordNotice>  $replies  what is written in the chat for the same records
     */
    private function deliver(string $inboxId, array $notices, array $replies): void
    {
        $writers = $this->journal->extensions()->implementing(RecordReplyWriter::class)->make();

        foreach ($writers as $writer) {
            $unshown = $writer->writeReply($inboxId, $replies);

            $this->tell(self::noticesAbout($notices, $unshown));

            return;
        }

        $this->tell($notices);
    }

    /**
     * The notices about one of the records.
     *
     * @param  list<RecordNotice>  $notices
     * @param  list<RecordReference>  $records
     * @return list<RecordNotice>
     */
    private static function noticesAbout(array $notices, array $records): array
    {
        $sources = array_map(static fn (RecordReference $record): string => $record->toText(), $records);

        return array_values(array_filter(
            $notices,
            static fn (RecordNotice $notice): bool => in_array($notice->source(), $sources, true),
        ));
    }

    /**
     * Starts each agent with its notice.
     *
     * @param  list<RecordNotice>  $notices
     */
    private function tell(array $notices): void
    {
        foreach ($notices as $notice) {
            $this->events->dispatch(new RecordReplyUnwritten($notice->actorId(), $notice->source(), $notice->text()));
        }
    }
}
