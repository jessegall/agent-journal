<?php

declare(strict_types=1);

namespace App\Scripts\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum ScriptEffectType: string
{
    case Guidance = 'guidance';
    case Command = 'command';
    case Message = 'message';
}
