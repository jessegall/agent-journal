<?php

declare(strict_types=1);

namespace App\Http\Components\Field\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum FieldStyle: string
{
    case Search = 'search';
    case Text = 'text';
    case Secret = 'secret';
    case Toggle = 'toggle';
    case Area = 'area';
    case Choice = 'choice';
}
