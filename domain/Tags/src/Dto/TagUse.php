<?php

declare(strict_types=1);

namespace Domain\Tags\Dto;

use App\Engine\Options\Option;

/**
 * How many records a viewer finds with one tag, by the type of the record.
 */
final readonly class TagUse
{
    /**
     * @param  string  $tagId
     * @param  array<string, int>  $countByType
     */
    public function __construct(public string $tagId, public array $countByType) {}

    /**
     * How many records there are of all types together.
     */
    public function total(): int
    {
        return array_sum($this->countByType);
    }

    /**
     * How many records there are of the type.
     */
    public function countOf(TaggableType $type): int
    {
        return Option::fromArraysValue($this->countByType, $type->type)->getOrElse(0);
    }
}
