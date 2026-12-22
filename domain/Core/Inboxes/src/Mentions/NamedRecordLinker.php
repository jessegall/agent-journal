<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mentions;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\Contracts;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Override;

/**
 * Links the records a text names to the records the text belongs to.
 */
final readonly class NamedRecordLinker implements Contracts\NamedRecordLinker
{
    public function __construct(
        private MentionReader $mentions,
        private LinkReader $links,
        private CommandBus $commands,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function linkNamedIn(string $text, array $holders): void
    {
        foreach ($this->mentions->recordsIn($text) as $record) {
            foreach ($holders as $holder) {
                if ($this->isLinkable($record, $holder)) {
                    $this->commands->dispatch(self::linkBetween($record, $holder));
                }
            }
        }
    }

    /**
     * The link of a record to the text that names it. An inbox named outside the inboxes is linked the other way round,
     * as an inbox is about the records its links lead to, and not about each record that names it.
     */
    private static function linkBetween(RecordReference $record, RecordReference $holder): CreateLinkCommand
    {
        $isWithinInbox = $holder->isOf(Inbox::class) || $holder->isOf(Message::class);

        if ($record->isOf(Inbox::class) && ! $isWithinInbox) {
            return new CreateLinkCommand($holder->toText(), $record->toText());
        }

        return new CreateLinkCommand($record->toText(), $holder->toText());
    }

    /**
     * Whether the record is another one than the holder, and not linked to it yet.
     */
    private function isLinkable(RecordReference $record, RecordReference $holder): bool
    {
        return $record->doesNotEqual($holder) && ! $this->links->isLinked($record, $holder);
    }
}
