<?php

declare(strict_types=1);

namespace Tests\Fixtures\Web\Types\CollectionProperties;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class CollectionData extends Data
{
    use DeclaresCollection;
}
