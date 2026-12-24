<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Dto;

use App\Engine\Data\JournalDto;

/**
 * What the journal that made the invite said when this one joined: its id for the link, its name and the kinds of
 * change it knows.
 */
final class JoinedHost extends JournalDto
{
    /**
     * @param  string  $hostLinkId
     * @param  string  $journalName
     * @param  list<string>  $knownKinds
     */
    public function __construct(
        public readonly string $hostLinkId,
        public readonly string $journalName,
        public readonly array $knownKinds,
    ) {}
}
