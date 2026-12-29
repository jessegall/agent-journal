<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;

/**
 * Finds the records that can be docked in a chat by hand.
 */
final readonly class DockableRecordReader
{
    public function __construct(
        private RecordCardRegistry $cards,
        private RecordTypeRegistry $records,
    ) {}

    /**
     * The record of the text; none when its card offers no docking, shows the viewer nothing, or when others may not
     * open it, as a draft.
     *
     * @param  string  $text
     * @return Option<RootModel>
     */
    public function find(string $text): Option
    {
        return RecordReference::findInText($text)
            ->filter($this->cards->isOfferedForDock(...))
            ->filter(fn (RecordReference $record): bool => $this->cards->cardsOf([$record]) !== [])
            ->flatMap($this->records->findRecord(...));
    }
}
