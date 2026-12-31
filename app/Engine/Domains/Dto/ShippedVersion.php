<?php

declare(strict_types=1);

namespace App\Engine\Domains\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Domains\ShippedText;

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
     * The digest of the text of each part, by its name.
     *
     * @return array<string, string>
     */
    public function digests(): array
    {
        return array_map(ShippedText::digestOf(...), $this->parts);
    }

    /**
     * The text of each part that takes this version's: one not changed since what was written down, or one that holds
     * this text already.
     *
     * @param  array<string, string>  $current  what each part holds
     * @param  array<string, string>  $kept  the digest written down of what was shipped to each part
     * @return array<string, string>
     */
    public function takenBy(array $current, array $kept): array
    {
        return array_filter(
            $this->parts,
            static function (string $ours, string $part) use ($current, $kept): bool {
                $own = ShippedText::digestOf($current[$part]);

                return ($kept[$part] ?? $own) === $own || $own === ShippedText::digestOf($ours);
            },
            ARRAY_FILTER_USE_BOTH,
        );
    }

    /**
     * The text of the part.
     */
    public function textOf(string $part): string
    {
        return $this->parts[$part];
    }
}
