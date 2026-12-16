<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;
use Domain\Toolkits\Data\EntryDefinitionData;
use Domain\Toolkits\Enums\EntryOrigin;

/**
 * A checked definition of a catalogue entry, ready to be saved as its next revision: its key, origin, name and
 * definition, the digest of that definition, the keys it reaches, and the version it was read at.
 */
final class EntryReview extends JournalDto
{
    /**
     * @param  string  $key
     * @param  EntryOrigin  $origin
     * @param  string  $name
     * @param  EntryDefinitionData  $definition
     * @param  string  $digest  the SHA-256 of the definition in its canonical order
     * @param  list<string>  $reachableKeys  every entry key the definition reaches, itself included
     * @param  int  $expectedVersion  the version the change was made from; 0 for a new entry
     */
    public function __construct(
        public readonly string $key,
        public readonly EntryOrigin $origin,
        public readonly string $name,
        public readonly EntryDefinitionData $definition,
        public readonly string $digest,
        public readonly array $reachableKeys,
        public readonly int $expectedVersion,
    ) {}
}
