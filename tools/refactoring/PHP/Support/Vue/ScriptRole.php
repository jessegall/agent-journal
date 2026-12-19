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

    /**
     * Whether the name's value has this role; false for a name the script does not explain.
     */
    public function isRoleOf(ScriptValue|null $value = null): bool
    {
        return $value instanceof ScriptValue && $value->role->is($this);
    }
}
