<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

/**
 * Writes the stored value of a part of one kind of shipped record as a user reads it.
 */
interface ShippedPartTexts
{
    /**
     * The value of the part in words, one line for each entry it holds.
     */
    public function shownAs(string $part, string $value): string;
}
