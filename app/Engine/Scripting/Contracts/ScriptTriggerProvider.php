<?php

declare(strict_types=1);

namespace App\Engine\Scripting\Contracts;

/**
 * A domain that adds triggers a script can wait for.
 */
interface ScriptTriggerProvider
{
    /**
     * The domain's triggers.
     *
     * @return list<class-string<ScriptTrigger>>
     */
    public function scriptTriggers(): array;
}
