<?php

declare(strict_types=1);

namespace App\Http\Components\Progress;

use App\Http\Components\Layout\LayoutPartData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class LayoutProgress extends LayoutPartData
{
    protected const string RENDERER = 'components/Progress/LayoutProgress';
}
