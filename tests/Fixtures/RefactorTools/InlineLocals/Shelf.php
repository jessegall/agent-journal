<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\InlineLocals;

use Generator;

final class Shelf
{
    public function labels(string $first, string $second): array
    {
        $labels = [
            $first,
            $second,
        ];

        return $labels;
    }

    public function steps(string $first, string $second): Generator
    {
        $titles = [
            $first,
            $second,
        ];
        yield new StockShelf('Fiction', $titles);
    }

    public function firstLabel(array $labels): mixed
    {
        $found = $this->labelsOf($labels);

        return $found->first();
    }

    public function counted(string $first): int
    {
        $count = $this->countOf($first);

        return $this->doubled($count);
    }

    public function twice(string $first): array
    {
        $labels = [
            $first,
        ];
        $this->keep($labels);

        return $labels;
    }

    public function apart(string $first): array
    {
        $labels = [
            $first,
        ];
        $count = 1;

        return $labels;
    }

    public function isDark(Shade $shade, bool $isLit): bool
    {
        $isDark = $shade->is(Shade::Dark);

        return $isDark && $isLit;
    }

    public function warn(Shade $shade): void
    {
        $isPale = $shade->isNot(Shade::Pale);

        if (! $isPale) {
            $this->keep([]);
        }
    }

    public function isKept(bool $isLit): bool
    {
        $isMany = $this->countOf('dark') > 1;

        return $isMany && $isLit;
    }

    public function isOpen(Shade $shade, bool $isLit): bool
    {
        $isEither = $shade->is(Shade::Dark) || $shade->is(Shade::Pale);

        return $isEither && $isLit;
    }

    private function keep(array $labels): void {}
}
