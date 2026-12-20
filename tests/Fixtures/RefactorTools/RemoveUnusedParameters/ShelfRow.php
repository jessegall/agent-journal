<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RemoveUnusedParameters;

use Override;
use Vendor\Rows\VendorRow;

final class ShelfRow extends VendorRow
{
    public string $label = 'Fiction';

    public static function of(string $label, string $icon): self
    {
        $row = new self();
        $row->label = $label;

        return $row;
    }

    #[Override]
    public function draw(string $theme): string
    {
        return $this->label;
    }
}

final readonly class ShelfRows
{
    public function first(object $unknown): array
    {
        return [ShelfRow::of('Plays', 'mask'), $unknown->of('Poetry', 'quill')];
    }
}

/**
 * A maker that hands on all its values at once, so each of them is read.
 */
final class ShelfValues
{
    public static function new(string $label, int $width): array
    {
        return get_defined_vars();
    }

    public static function narrow(): array
    {
        return self::new('top', 1);
    }
}
