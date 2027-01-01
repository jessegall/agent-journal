<?php

declare(strict_types=1);

namespace App\Engine\Storage\Dto;

use App\Engine\Data\JournalDto;

/**
 * A disk the journal writes on, with how much of it is free.
 */
final class Disk extends JournalDto
{
    private const int GIGABYTE = 1073741824;

    private const int WARNING_BYTES = 10 * self::GIGABYTE;

    private const int CRITICAL_BYTES = 3 * self::GIGABYTE;

    private const float WARNING_SHARE = 0.1;

    /**
     * @param  string  $key  what tells this disk from the others
     * @param  string  $name
     * @param  int  $totalBytes
     * @param  int  $freeBytes
     */
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly int $totalBytes,
        public readonly int $freeBytes,
    ) {}

    /**
     * Whether little is free: under a tenth or 10 GB, whichever is less for a small disk, or so little it is critical.
     */
    public function isLow(): bool
    {
        $warning = min((int) ($this->totalBytes * self::WARNING_SHARE), self::WARNING_BYTES);

        return $this->freeBytes < $warning || $this->isCritical();
    }

    /**
     * Whether it is nearly full.
     */
    public function isCritical(): bool
    {
        return $this->freeBytes < self::CRITICAL_BYTES;
    }
}
