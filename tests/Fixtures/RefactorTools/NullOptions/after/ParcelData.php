<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\NullOptions;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\Options\None;
use App\Engine\Options\Some;

/**
 * A parcel that may have a note and a weight.
 */
final class ParcelData extends JournalData
{
    /**
     * @param string $name
     * @param Option<string> $note what the sender wrote on it
     * @param Option<int> $weight
     */
    public function __construct(
        public readonly string $name,
        public readonly Option $note = new None(),
        public readonly Option $weight = new None(),
    ) {}

    /**
     * The parcel with the note.
     */
    public function withNote(string $note): self
    {
        return clone($this, ['note' => new Some($note)]);
    }

    /**
     * The note, or the name when there is none.
     */
    public function label(): string
    {
        return $this->note->getOrElse($this->name);
    }
}
