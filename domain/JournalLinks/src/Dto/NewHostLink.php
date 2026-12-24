<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Dto;

use App\Engine\Data\JournalDto;

/**
 * What the journal that joins gave for its link: its name, the digest of its key and the kinds of change it
 * understands.
 */
final class NewHostLink extends JournalDto
{
    /**
     * @param  string  $journalName
     * @param  string  $keyDigest
     * @param  list<string>  $knownTypes
     */
    public function __construct(
        public readonly string $journalName,
        public readonly string $keyDigest,
        public readonly array $knownTypes,
    ) {}
}
