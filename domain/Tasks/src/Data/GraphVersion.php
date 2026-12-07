<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use Spatie\LaravelData\Data;

final class GraphVersion extends Data
{
    public function __construct(public readonly string $version) {}
}
