<?php

declare(strict_types=1);

namespace App\Engine\Domains\Dto;

use App\Engine\Data\JournalDto;

/**
 * A record as this version ships it: the key it is found again by, and the text of each part.
 */
final class ShippedVersion extends JournalDto
{
    /**
     * @param  string  $key
     * @param  array<string, string>  $parts  the text of each part by its name
     */
    public function __construct(
        public readonly string $key,
        public readonly array $parts,
    ) {}

    /**
     * The text of the part.
     */
    public function textOf(string $part): string
    {
        return $this->parts[$part];
    }
}
