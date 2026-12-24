<?php

declare(strict_types=1);

namespace Domain\Automation\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The colour of the icon of an example.
 */
#[TypeScript]
enum ExampleTone: string
{
    use ComparesSelf;

    case Red = 'red';
    case Orange = 'orange';
    case Yellow = 'yellow';
    case Blue = 'blue';
    case Cyan = 'cyan';
    case Violet = 'violet';
    case Teal = 'teal';
    case Green = 'green';
}
