<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\AddCallArguments;

final readonly class Shelf
{
    public function __construct(public int $width, public string $label) {}
}
