<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\ClientDeclaration;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class RecordPreviewData extends Data
{
    /** @param list<string> $titles */
    public function __construct(public readonly array $titles) {}
}
