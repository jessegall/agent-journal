<?php

declare(strict_types=1);

namespace App\Engine\Testing\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Records\Attributes\DecodesAnyJson;

/**
 * One line of a driver's recording: the start it belongs to, the direction it went and what it held.
 */
final class RecordedLine extends JournalDto
{
    /**
     * @param  string  $direction  in or out between the journal and the driver, or type, screen or hook in a terminal
     * @param  string  $generation  the start of the driver it belongs to
     * @param  string  $line
     */
    public function __construct(
        public readonly string $direction,
        public readonly string $generation,
        public readonly string $line,
    ) {}

    /**
     * The line that one JSON line of a recording file holds.
     */
    #[DecodesAnyJson]
    public static function ofJson(string $json): self
    {
        return self::from(json_decode($json, true, flags: JSON_THROW_ON_ERROR));
    }

    /**
     * Whether it went in the direction.
     */
    public function isInDirection(string $direction): bool
    {
        return $this->direction === $direction;
    }
}
