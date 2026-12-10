<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Dtos;

use Spatie\LaravelData\Dto;

/**
 * Which names a grant lets through: every one, or only those listed. A list may be empty and then admits none.
 *
 * @deprecated
 */
final class AllowedNameList extends Dto
{
    /**
     * @param  list<string>  $names
     */
    private function __construct(
        public readonly bool $isRestricted,
        public readonly array $names,
    ) {}

    public static function all(): self
    {
        return new self(false, []);
    }

    /**
     * @param  list<string>  $names
     */
    public static function only(array $names): self
    {
        $unique = array_unique($names);

        return new self(true, array_values($unique));
    }

    public function admits(string $name): bool
    {
        return ! $this->isRestricted || in_array($name, $this->names, true);
    }

    public function isRestricted(): bool
    {
        return $this->isRestricted;
    }

    /**
     * The listed names of a restricted grant; an unrestricted grant lists none, so ask isRestricted() first.
     *
     * @return list<string>
     */
    public function names(): array
    {
        return $this->names;
    }

    public function hasNoneAllowed(): bool
    {
        return $this->isRestricted && $this->names === [];
    }
}
