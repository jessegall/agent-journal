<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\BlankStrings;

use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A cabinet as the frontend reads it: a #[Present] note and a label, both left for a hand fix.
 */
#[TypeScript]
final class CabinetData extends Data
{
    public function __construct(
        #[Present]
        public readonly string $note = '',
        public readonly string $label = '',
    ) {}
}
