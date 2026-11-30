<?php

declare(strict_types=1);

namespace App\Http\Components\Box;

use App\Http\Components\Layout\LayoutPartData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class LayoutBox extends LayoutPartData
{
    protected const string RENDERER = 'components/Box/LayoutBox';
}
