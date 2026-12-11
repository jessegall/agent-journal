<?php

declare(strict_types=1);

namespace App\Http\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One line of a reader's section, such as a record's log line, with an optional note beside it, such as its time.
 */
#[TypeScript]
final class ReaderLineData extends Data
{
    public function __construct(
        public readonly string $text,
        public readonly string|Optional $note,
    ) {}
}
