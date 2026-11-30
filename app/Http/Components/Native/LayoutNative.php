<?php

declare(strict_types=1);

namespace App\Http\Components\Native;

use App\Http\Components\Layout\LayoutPartData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class LayoutNative extends LayoutPartData
{
    protected const string RENDERER = 'components/Native/LayoutNative';
}
