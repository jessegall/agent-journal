<?php

declare(strict_types=1);

namespace App\Http\Components\Collection\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum CollectionStyle: string
{
    case List = 'list';
    case Facts = 'facts';
    case Choices = 'choices';
}
