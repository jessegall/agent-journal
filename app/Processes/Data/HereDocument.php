<?php

declare(strict_types=1);

namespace App\Processes\Data;

use App\Processes\Grammar\Data\SourceRange;
use Spatie\LaravelData\Data;

/**
 * A here-document: its delimiter, whether the delimiter was quoted (no expansion in the body), whether <<- strips
 * leading tabs, and where its body sits in the source.
 */
final class HereDocument extends Data
{
    public function __construct(
        public readonly string $delimiter,
        public readonly bool $isQuoted,
        public readonly bool $stripsTabs,
        public readonly SourceRange $body,
    ) {}
}
