<?php

declare(strict_types=1);

namespace App\Http\Components\Notice\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum NoticeTone: string
{
    case Neutral = 'neutral';
    case Success = 'success';
    case Warning = 'warning';
    case Error = 'error';
    case Empty = 'empty';
    case First = 'first';
    case Stale = 'stale';
    case Status = 'status';
}
