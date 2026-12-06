<?php

declare(strict_types=1);

namespace Tests\Fixtures\Web\Types\HiddenProperties;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class HiddenPropertiesData extends Data
{
    use DeclaresHiddenProperties;
}
