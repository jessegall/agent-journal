<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How a driver's mark is drawn: in its own colours, or in the text colour so it follows light and dark.
 *
 * @deprecated
 */
#[TypeScript]
enum MarkTone: string
{
    case Brand = 'own';
    case CurrentColor = 'current-color';
}
