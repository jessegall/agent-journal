<?php

declare(strict_types=1);

namespace App\Http\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How strongly the note beside a navigation link shows: muted, or fainter still.
 */
#[TypeScript]
enum LinkNoteTone: string
{
    use ComparesSelf;
    case Muted = 'muted';
    case Faint = 'faint';
    case Good = 'good';
}
