<?php

declare(strict_types=1);

namespace Tests\Fixtures\ValidationAttributeLists;

use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;

final class PlainNote
{
    #[Hidden, Filled, Max(120)]
    public string $text = '';
}
