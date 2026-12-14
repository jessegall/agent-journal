<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Vue;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How a template uses a name of its script.
 */
enum ScriptRole
{
    use ComparesSelf;
    case Import;
    case Value;
    case Model;
    case Action;
    case Emitter;
}
