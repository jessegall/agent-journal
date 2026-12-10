<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Dtos;

use App\Deprecated\Processes\Grammar\Dtos\SourceRange;
use Spatie\LaravelData\Dto;

/**
 * A here-document: its delimiter, whether the delimiter was quoted (no expansion in the body), whether <<- strips
 * leading tabs, and where its body sits in the source.
 *
 * @deprecated
 */
final class HereDocument extends Dto
{
    public function __construct(
        public readonly string $delimiter,
        public readonly bool $isQuoted,
        public readonly bool $stripsTabs,
        public readonly SourceRange $body,
    ) {}

    /**
     * The body line as it is compared with the delimiter: its leading tabs stripped for a <<- here document.
     */
    public static function comparedLine(bool $stripsTabs, string $line): string
    {
        if (! $stripsTabs) {
            return $line;
        }

        return ltrim($line, "\t");
    }
}
