<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Data;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One version of a record's text, without its text: its id, the label users read, and how many source lines it has.
 *
 * @deprecated
 */
#[TypeScript]
final class TextVersionSummary extends Data
{
    public function __construct(
        #[MapName('id')]
        public readonly string $version,
        public readonly string $label,
        public readonly int $lineCount,
    ) {}
}
