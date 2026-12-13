<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\DocBlocks;

use Override;

interface Labelled
{
    /**
     * What stands on the label.
     */
    public function label(): string;

    /**
     * The books.
     *
     * @return list<string>
     */
    public function books(): array;
}

final class LoneBlock implements Labelled
{
    #[Override]
    public function label(): string
    {
        return 'lone';
    }

    /**
     * The books on the shelf.
     */
    #[Override]
    public function books(): array
    {
        return [];
    }
}

final class NarrowerBlock implements Labelled
{
    #[Override]
    public function label(): string
    {
        return 'narrower';
    }

    /**
     * @return array{}
     */
    #[Override]
    public function books(): array
    {
        return [];
    }
}

final class OwnMethods
{
    // ----------[ Queries ]----------

    public function __construct(private int $size) {}

    private function size(): int|null
    {
        return $this->size;
    }

    // ----------[ Internals ]----------

    /**
     * Whether nothing fits.
     */
    private function isFull(): bool
    {
        return $this->size() === 0;
    }

    public function test_it(): void {}
}

final class Alike
{
    public function name(): string
    {
        return 'alike';
    }

    public function size(): int
    {
        return 1;
    }
}
