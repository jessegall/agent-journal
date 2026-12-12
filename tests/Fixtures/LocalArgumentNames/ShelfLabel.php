<?php

declare(strict_types=1);

namespace Tests\Fixtures\LocalArgumentNames;

final readonly class ShelfLabel
{
    public function __construct(public string $text, public int $width) {}
}
