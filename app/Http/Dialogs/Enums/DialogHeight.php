<?php

declare(strict_types=1);

namespace App\Http\Dialogs\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How high the body of a dialog that is read is, known before its content is there: a few facts, a text, or output.
 */
#[TypeScript]
enum DialogHeight: string
{
    use ComparesSelf;

    case Short = 'short';
    case Middle = 'middle';
    case Tall = 'tall';
}
