<?php

declare(strict_types=1);

namespace Domain\Secrets\Dto;

use App\Engine\Data\JournalDto;

/**
 * The name of a secret with the reference of its sealed value.
 */
final class SealedSecret extends JournalDto
{
    public function __construct(
        public readonly string $name,
        public readonly string $reference,
    ) {}
}
