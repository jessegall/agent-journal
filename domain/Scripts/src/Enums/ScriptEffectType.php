<?php

declare(strict_types=1);

namespace Domain\Scripts\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
enum ScriptEffectType: string
{
    case Guidance = 'guidance';
    case Command = 'command';
    case Message = 'message';
}
