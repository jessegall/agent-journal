<?php

declare(strict_types=1);

namespace App\Http\Components\Notice\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum NoticeStyle: string
{
    case Neutral = 'neutral';
    case Success = 'success';
    case Warning = 'warning';
    case Error = 'error';
    case Empty = 'empty';
    case First = 'first';
    case Refusal = 'refusal';
    case Skeleton = 'skeleton';
    case Stale = 'stale';
    case Callout = 'callout';
    case Status = 'status';
    case Retry = 'retry';
}
