<?php

declare(strict_types=1);

namespace Tests\Fixtures\InlineLocals;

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

    public function placed(string $first, string $second): void
    {
        $label = $this->labelOf($first);

        $this->place(
            $label,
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
        $label = $this->labelOf($first);
        $other = $this->labelOf($second);

        $this->place(
            $label,
            $other,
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

    private function with(string ...$labels): self
    {
        return $this;
    }

    private function fill(string $first, array &$labels): bool
    {
        $labels[] = $first;

        return true;
    }

    public function labelBeforeRead(string $first): array
    {
        $label = $this->labelOf($first);
        $before = $this->labelOf('before');

        $this->place(
            $label,
            $first,
        );

        return [$before, $this->labelOf('after')];
    }

    public function labelOfRecord(): string
    {
        $record = $this->request->record();

        return $record->label();
    }
}
