<?php

declare(strict_types=1);

namespace App\Http\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum ScrollReadStatus: string
{
    case Ready = 'ready';
    case Expired = 'expired';
    case Denied = 'denied';
}
