<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Ticks;

/**
 * The state type keys marked as ticking.
 *
 * @deprecated
 */
final readonly class TickingTypeList
{
    /**
     * @param  list<string>  $typeKeys
     */
    public function __construct(private array $typeKeys) {}

    public function contains(string $typeKey): bool
    {
        return in_array($typeKey, $this->typeKeys, true);
    }

    /**
     * @return list<string>
     */
    public function typeKeys(): array
    {
        return $this->typeKeys;
    }
}
