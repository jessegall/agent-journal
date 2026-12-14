<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a piece of a script is, in the order a script holds them.
 */
enum ScriptPieceType: string
{
    use ComparesSelf;
    case Import = 'import';
    case GlobalScope = 'global_scope';
    case Store = 'store';
    case LocalScope = 'local_scope';
    case Block = 'block';
    case Other = 'other';
}
