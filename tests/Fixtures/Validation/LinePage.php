<?php

declare(strict_types=1);

namespace Tests\Fixtures\Validation;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

final class LinePage extends Data
{
    /**
     * @param  list<ShortLine>  $lines
     */
    public function __construct(
        public readonly ShortLine $title,
        #[DataCollectionOf(ShortLine::class)]
        public readonly array $lines,
    ) {}
}
