<?php

declare(strict_types=1);

namespace App\Http\Components\Form\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum FormStyle: string
{
    case Stack = 'stack';
    case Inline = 'inline';
    case Live = 'live';
}
