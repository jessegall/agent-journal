<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Dto;

use App\Engine\Data\JournalDto;
use Domain\JournalLinks\Enums\LinkChangeKind;

/**
 * What changed about a message here, and which version of its words that made.
 */
final class NewLinkChange extends JournalDto
{
    public function __construct(
        public readonly LinkChangeKind $kind,
        public readonly string $messageId,
        public readonly int $revision,
    ) {}
}
