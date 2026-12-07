<?php

declare(strict_types=1);

namespace Domain\Problems\Data;

use Spatie\LaravelData\Data;

final class ProblemHelpAddress extends Data
{
    public function __construct(public readonly string $url) {}
}
