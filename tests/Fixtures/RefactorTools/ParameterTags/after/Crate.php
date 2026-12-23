<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ParameterTags;

use PhpOption\Option;

/**
 * A crate whose tagged methods name every parameter, or forget some.
 */
final class Crate
{
    /**
     * Packs the items into the crate.
     *
     * @param  list<string>  $items
     * @param  string  $label
     * @param  bool  $isFragile
     * @return int
     */
    public function pack(array $items, string $label, bool $isFragile): int
    {
        return count($items) + strlen($label) + (int) $isFragile;
    }

    /**
     * The crate's label.
     *
     * @param  string|null  $prefix
     * @param  string  ...$parts
     * @return string
     */
    public function label(?string $prefix, string ...$parts): string
    {
        return $prefix.implode('', $parts);
    }

    /**
     * Stacks the crate on another.
     *
     * @param  Crate  $top
     * @param  Option<Crate>  $below
     * @return self
     */
    public function stack(Crate $top, Option $below): self
    {
        return $top;
    }

    /**
     * Seals the crate.
     */
    public function seal(string $tape): void {}

    // ----------[ Getters ]----------

    /**
     * The crate's weight with a load in it.
     *
     * @param  int  $load
     * @return int
     */
    public function weightWith(int $load): int
    {
        return $load;
    }
}
