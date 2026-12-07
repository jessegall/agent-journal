<?php

declare(strict_types=1);

namespace App\Processes\Data;

use Spatie\LaravelData\Data;

final class SegmentText extends Data
{
    public function __construct(public readonly string $text) {}
}
