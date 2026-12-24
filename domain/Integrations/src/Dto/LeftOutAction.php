<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;

/**
 * An action of a proposed service that cannot be offered, and why.
 */
final class LeftOutAction extends JournalDto
{
    public function __construct(
        public readonly string $key,
        public readonly string $reason,
    ) {}
}
