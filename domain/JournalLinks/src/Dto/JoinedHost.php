<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Records\Attributes\ExternalId;

/**
 * What the journal that made the invite gave when this one joined: its id for the link, its name and the kinds of
 * change it understands.
 */
final class JoinedHost extends JournalDto
{
    /**
     * @param  string  $hostLinkId
     * @param  string  $journalName
     * @param  list<string>  $knownTypes
     */
    public function __construct(
        #[ExternalId('another journal')]
        public readonly string $hostLinkId,
        public readonly string $journalName,
        public readonly array $knownTypes,
    ) {}
}
