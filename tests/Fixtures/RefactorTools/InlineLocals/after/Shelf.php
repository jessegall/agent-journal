<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\InlineLocals;

use Generator;

final class Shelf
{
    public function labels(string $first, string $second): array
    {
        return [
            $first,
            $second,
        ];
    }

    public function steps(string $first, string $second): Generator
    {
        yield new StockShelf('Fiction', [
            $first,
            $second,
        ]);
    }

    public function firstLabel(array $labels): mixed
    {
        return $this->labelsOf($labels)->first();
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
        return $shade->is(Shade::Dark) && $isLit;
    }

    public function warn(Shade $shade): void
    {
        if (! $shade->isNot(Shade::Pale)) {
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
        return ($shade->is(Shade::Dark) || $shade->is(Shade::Pale)) && $isLit;
    }

    private function keep(array $labels): void {}
}
