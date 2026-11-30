<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Library;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class BookPreviewData extends Data
{
    /** @param list<string> $titles */
    public function __construct(public readonly array $titles) {}
}
