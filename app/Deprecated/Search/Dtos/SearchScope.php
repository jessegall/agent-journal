<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Dtos;

use Spatie\LaravelData\Dto;

/**
 * Which sources one search covers: every eligible source, or the one whose qualified key the caller chose.
 *
 * @deprecated
 */
final class SearchScope extends Dto
{
    private function __construct(public readonly string|null $within = null) {}

    public static function everywhere(): self
    {
        return new self();
    }

    public static function within(string $qualifiedKey): self
    {
        return new self($qualifiedKey);
    }

    public function isEverywhere(): bool
    {
        return $this->within === null;
    }

    public function covers(string $qualifiedKey): bool
    {
        return $this->within === null || $this->within === $qualifiedKey;
    }
}
