<?php

declare(strict_types=1);

namespace App\Engine\Scripting\Contracts;

/**
 * A domain that gives scripts fixed sets of values to compare with.
 */
interface ScriptEnumProvider
{
    /**
     * The fixed sets, each a class.
     *
     * @return list<class-string<ScriptEnum>>
     */
    public function scriptEnums(): array;
}
