<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How one value of a condition is filled in.
 */
#[TypeScript]
enum TriggerInputType: string
{
    use ComparesSelf;

    case Words = 'words';
    case Tokens = 'tokens';
    case Text = 'text';
    case Choice = 'choice';
}
