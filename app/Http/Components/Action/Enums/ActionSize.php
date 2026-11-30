<?php

declare(strict_types=1);

namespace App\Http\Components\Action\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum ActionSize: string
{
    case Normal = 'normal';
    case Small = 'small';
    case Large = 'large';
}
