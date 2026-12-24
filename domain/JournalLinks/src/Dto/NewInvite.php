<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Dto;

use App\Engine\Data\JournalDto;
use Carbon\CarbonInterface;

/**
 * What an invite is saved with: the name of the chat it opens, the digest of its code and until when it works.
 */
final class NewInvite extends JournalDto
{
    public function __construct(
        public readonly string $label,
        public readonly string $codeDigest,
        public readonly CarbonInterface $expiresAt,
    ) {}
}
