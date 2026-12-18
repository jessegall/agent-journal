<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * How large a disk is and how much of it is free.
 */
final class DiskSpace extends JournalDto
{
    /**
     * The total, the used and the free blocks of 1024 bytes in the line df prints for one disk.
     */
    private const string LINE = '/^\S.*\s(\d+)\s+(\d+)\s+(\d+)\s+\d+%\s/m';

    /**
     * The block bytes.
     */
    private const int BLOCK_BYTES = 1024;

    public function __construct(
        public readonly int $totalBytes,
        public readonly int $freeBytes,
    ) {}

    /**
     * The space `df -P -k` prints for one folder; none for an output that holds no disk.
     *
     * @param  string  $report
     * @return Option<self>
     */
    public static function fromDiskReport(string $report): Option
    {
        $isDiskLine = preg_match(self::LINE, $report, $blocks) === 1;

        if (! $isDiskLine) {
            return None::create();
        }

        return new Some(new self((int) $blocks[1] * self::BLOCK_BYTES, (int) $blocks[3] * self::BLOCK_BYTES));
    }
}
