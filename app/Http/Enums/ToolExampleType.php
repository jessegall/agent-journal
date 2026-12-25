<?php

declare(strict_types=1);

namespace App\Http\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where the value of a field in an example call comes from: one the tool takes as it is, a number or a yes or no, or only
 * the words that say what to fill in.
 */
#[TypeScript]
enum ToolExampleType: string
{
    use ComparesSelf;
    case Value = 'value';
    case Literal = 'literal';
    case Words = 'words';
}
