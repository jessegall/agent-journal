<?php

declare(strict_types=1);

namespace Tests\Fixtures\RenamingToArray;

use Spatie\LaravelData\Data;

/**
 * A card that renames its number by hand.
 */
final class HandRenamedCard extends Data
{
    public function __construct(public readonly int $number) {}

    /**
     * @return array{doc_id: int}
     */
    public function toArray(): array
    {
        return ['doc_id' => $this->number];
    }
}
