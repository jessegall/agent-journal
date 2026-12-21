<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mentions;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\Contracts;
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
                    $this->commands->dispatch(new CreateLinkCommand($record->toText(), $holder->toText()));
                }
            }
        }
    }

    /**
     * Whether the record is another one than the holder, and not linked to it yet.
     */
    private function isLinkable(RecordReference $record, RecordReference $holder): bool
    {
        return $record->doesNotEqual($holder) && ! $this->links->isLinked($record, $holder);
    }
}
