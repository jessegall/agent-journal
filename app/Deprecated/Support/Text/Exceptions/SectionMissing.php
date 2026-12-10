<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Text\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use InvalidArgumentException;

/**
 * A section that is not in the text, or a heading that names several.
 *
 * @deprecated
 */
final class SectionMissing extends InvalidArgumentException implements CommandRefusal
{
    public static function number(int $number, int $count): self
    {
        return new self("There is no section {$number}; the text has {$count} sections.");
    }

    public static function named(string $heading): self
    {
        return new self("No section is headed {$heading}.");
    }

    /**
     * @param  list<int>  $numbers
     */
    public static function ambiguous(string $heading, array $numbers): self
    {
        return new self(
            count($numbers)." sections are headed {$heading} (sections ".implode(
                ', ',
                $numbers,
            ).'); name the section by its number.',
        );
    }

    public static function levelChanged(int $number): self
    {
        return new self(
            sprintf(
                'The new text of section %s starts with a heading of another level; keep its level or edit the outline.',
                $number,
            ),
        );
    }
}
