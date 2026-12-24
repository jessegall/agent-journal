<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Dto;

use App\Engine\Data\JournalDto;

/**
 * What a link is saved with while this journal joins another one: where that one is, the digest of the code of its
 * invite and the reference that names the sealed key.
 */
final class NewGuestLink extends JournalDto
{
    public function __construct(
        public readonly string $address,
        public readonly string $journalName,
        public readonly string $codeDigest,
        public readonly string $keyReference,
    ) {}
}
