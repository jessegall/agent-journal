<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;

/**
 * The integration a proposal changes, in the version the agent read.
 */
final class ProposedChange extends JournalDto
{
    public function __construct(
        public readonly string $accountId,
        public readonly int $baseVersion,
    ) {}
}
