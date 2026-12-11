<?php

declare(strict_types=1);

namespace Tests\Fixtures\LazyPageObjects;

use Spatie\LaravelData\Data;

final class NoteData extends Data
{
    public function __construct(public readonly string $text) {}
}
