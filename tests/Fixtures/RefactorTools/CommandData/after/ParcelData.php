<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\CommandData;

use App\Engine\Data\CommandData;

final class ParcelData extends CommandData
{
    /**
     * @param  string  $label
     * @param  int  $weight
     * @param  list<string>  $stamps
     */
    public function __construct(
        public readonly string $label,
        public readonly int $weight = 1,
        public readonly array $stamps = [],
    ) {}

    public static function new(string $label, int $weight = 1, string ...$stamps): static
    {
        return static::validateAndCreate(get_defined_vars());
    }

    /**
     * A parcel of books.
     */
    public static function ofBooks(): self
    {
        return self::new('Books', stamps: ['Printed matter']);
    }
}
