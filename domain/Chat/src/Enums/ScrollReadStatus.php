<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum ScrollReadStatus: string
{
    case Ready = 'ready';
    case Expired = 'expired';
    case Refused = 'refused';
}
