<?php

declare(strict_types=1);

namespace App\Http\Components\Text\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum BadgeTone: string
{
    case Quiet = 'quiet';
    case Good = 'good';
    case Warn = 'warn';
    case Danger = 'danger';
    case Busy = 'busy';
    case Waiting = 'waiting';
}
