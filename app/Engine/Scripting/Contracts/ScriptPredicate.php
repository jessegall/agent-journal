<?php

declare(strict_types=1);

namespace App\Engine\Scripting\Contracts;

use App\Engine\Scripting\Enums\ScriptType;

/**
 * A yes or no test of one value, such as IS EMPTY.
 */
interface ScriptPredicate extends ScriptCondition
{
    /**
     * The types it applies to; none for every type.
     *
     * @return list<ScriptType>
     */
    public function types(): array;

    /**
     * Whether the value is so.
     */
    public function holds(mixed $value): bool;
}
