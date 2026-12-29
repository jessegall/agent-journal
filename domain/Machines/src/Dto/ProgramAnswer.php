<?php

declare(strict_types=1);

namespace Domain\Machines\Dto;

use App\Engine\Data\JournalDto;

/**
 * What a machine answered to a newer program: the status, and why it did not take it.
 */
final class ProgramAnswer extends JournalDto
{
    private const int REFUSED = 422;

    public function __construct(
        public readonly int $status,
        public readonly string $reason,
    ) {}

    /**
     * Whether the machine checked the program and did not take it.
     */
    public function isRefusal(): bool
    {
        return $this->status === self::REFUSED;
    }
}
