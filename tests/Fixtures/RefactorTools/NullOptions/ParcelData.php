<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\NullOptions;

use App\Engine\Data\JournalData;

/**
 * A parcel that may have a note and a weight.
 */
final class ParcelData extends JournalData
{
    /**
     * @param  string  $name
     * @param  string|null  $note  what the sender wrote on it
     * @param  int|null  $weight
     */
    public function __construct(
        public readonly string $name,
        public readonly string|null $note = null,
        public readonly int|null $weight = null,
    ) {}

    /**
     * The parcel with the note.
     */
    public function withNote(string $note): self
    {
        return clone($this, ['note' => $note]);
    }

    /**
     * The note, or the name when there is none.
     */
    public function label(): string
    {
        return $this->note ?? $this->name;
    }
}
