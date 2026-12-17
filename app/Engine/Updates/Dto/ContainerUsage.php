<?php

declare(strict_types=1);

namespace App\Engine\Updates\Dto;

use App\Engine\Data\JournalDto;

/**
 * What one of the journal's containers uses now, as the updater reported it from docker stats.
 */
final class ContainerUsage extends JournalDto
{
    /**
     * The fields of one line of the report.
     */
    private const int FIELD_COUNT = 3;

    public function __construct(
        public readonly string $name,
        public readonly string $cpu,
        public readonly string $memory,
    ) {}

    /**
     * The usage one tab-separated line of the report holds: the memory in use, without the limit after it.
     */
    public static function ofLine(string $line): self
    {
        $given = explode("\t", $line);
        $fields = array_pad($given, self::FIELD_COUNT, '');
        $inUse = explode(' / ', $fields[2])[0];

        return new self(ltrim($fields[0], '/'), $fields[1], trim($inUse));
    }
}
