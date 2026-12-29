<?php

declare(strict_types=1);

namespace Domain\Machines\Dto;

use App\Engine\Data\JournalDto;

/**
 * Both keys as they are kept: where each secret half is sealed, the digest of the journal's key and the public half of
 * the order key in base64.
 */
final class MadeMachineKeys extends JournalDto
{
    public function __construct(
        public readonly string $journalKeyReference,
        public readonly string $journalKeyDigest,
        public readonly string $orderKeyReference,
        public readonly string $orderKey,
    ) {}
}
