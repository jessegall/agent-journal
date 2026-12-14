<?php

declare(strict_types=1);

namespace Tests\Fixtures\ParameterTags;

/**
 * A crate whose tagged methods name every parameter, or forget some.
 */
final class Crate
{
    /**
     * Packs the items into the crate.
     *
     * @param  list<string>  $items
     * @return int
     */
    public function pack(array $items, string $label, bool $isFragile): int
    {
        return count($items) + strlen($label) + (int) $isFragile;
    }

    /**
     * The crate's label.
     *
     * @return string
     */
    public function label(string $prefix): string
    {
        return $prefix;
    }

    /**
     * Seals the crate.
     */
    public function seal(string $tape): void {}

    /**
     * {@inheritDoc}
     */
    public function weigh(int $grams): int
    {
        return $grams;
    }

    /**
     * Opens the crate.
     *
     * @param  string  $tool
     * @param  int  $force
     * @return bool
     */
    public function open(string $tool, int $force): bool
    {
        return $tool !== '' && $force > 0;
    }
}
