<?php

declare(strict_types=1);

namespace App\Http\Charts;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Whether the numbers of a chart line can be drawn, and if not why.
 */
#[TypeScript]
enum ChartStatus: string
{
    case Ready = 'ready';
    case Empty = 'empty';
    case Gone = 'gone';
    case Off = 'off';
    case Labels = 'labels';
    case Narrow = 'narrow';
}
