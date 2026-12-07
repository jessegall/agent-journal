<?php

declare(strict_types=1);

namespace App\Projects\Data;

use Spatie\LaravelData\Data;

final class ExportKey extends Data
{
    public function __construct(public readonly string $key) {}
}
