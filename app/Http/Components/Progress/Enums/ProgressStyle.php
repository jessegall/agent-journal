<?php

declare(strict_types=1);

namespace App\Http\Components\Progress\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum ProgressStyle: string
{
    case Meter = 'meter';
    case Counted = 'counted';
    case Share = 'share';
    case Usage = 'usage';
    case UsageRow = 'usage-row';
}
