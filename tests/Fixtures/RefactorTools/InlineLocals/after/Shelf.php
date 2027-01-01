<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\InlineLocals;

use Generator;

final class Shelf
{
    public function conditional(Shade $shade, bool $enabled): bool
    {
        $isDark = $shade->is(Shade::Dark);

        return $enabled && $isDark;
    }

    public function changing(): array
    {
        $labels = [$this->labels];

        return $this->combine($this->change(), $labels);
    }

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

    public function placed(string $first, string $second): void
    {
        $this->place(
            $this->labelOf($first),
            $second,
        );
    }

    public function placedWorked(string $first, string $second): void
    {
        $label = $this->labelOf(trim($first));

        $this->place(
            $label,
            $second,
        );
    }

    public function chained(string $first, string $second): void
    {
        $this->place(
            $this->labelOf($first),
            $this->labelOf($second),
        );
    }

    private function keep(array $labels): void {}

    private function labelOf(string $first): string
    {
        return $first;
    }

    private function place(string $label, string $second): void {}

    public function spread(string $first, string $second): self
    {
        $labels = [
            $first,
            $second,
        ];

        return $this->with(...$labels);
    }

    public function filled(string $first): bool
    {
        $labels = [];

        return $this->fill($first, $labels);
    }

    public function placeAll(array $firsts, string $second): void
    {
        $label = $this->labelOf($second);

        foreach ($firsts as $first) {
            $this->place($label, $first);
        }
    }

    public function placeWhenKnown(bool $isKnown, string $first): void
    {
        $label = $this->labelOf($first);

        if ($isKnown) {
            $this->place($label, $first);
        }
    }

    public function mapped(array $firsts, string $second): array
    {
        $label = $this->labelOf($second);

        return array_map(fn (string $first): string => $first.$label, $firsts);
    }

    private function with(string ...$labels): self
    {
        return $this;
    }

    private function fill(string $first, array &$labels): bool
    {
        $labels[] = $first;

        return true;
    }
}
