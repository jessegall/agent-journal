<?php

declare(strict_types=1);

namespace App\Engine\Updates\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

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
     * The usage one tab-separated line of the report holds: the memory in use, without the limit after it; none for a
     * line that lacks a field.
     *
     * @param  string  $line
     * @return Option<self>
     */
    public static function ofLine(string $line): Option
    {
        $fields = explode("\t", $line);

        if (count($fields) < self::FIELD_COUNT) {
            return None::create();
        }

        $inUse = explode(' / ', $fields[2])[0];

        return new Some(new self(ltrim($fields[0], '/'), $fields[1], trim($inUse)));
    }
}
