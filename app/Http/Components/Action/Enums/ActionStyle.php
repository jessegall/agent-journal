<?php

declare(strict_types=1);

namespace App\Http\Components\Action\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum ActionStyle: string
{
    case Bordered = 'bordered';
    case Ghost = 'ghost';
    case Primary = 'primary';
    case Danger = 'danger';
}
