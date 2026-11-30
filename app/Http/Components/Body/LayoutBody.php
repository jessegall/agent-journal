<?php

declare(strict_types=1);

namespace App\Http\Components\Body;

use App\Http\Components\Layout\LayoutPartData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class LayoutBody extends LayoutPartData
{
    protected const string RENDERER = 'components/Body/LayoutBody';
}
