<?php

declare(strict_types=1);

namespace App\Engine\Scripting\Contracts;

/**
 * A domain that lets scripts run some of its commands.
 */
interface ScriptCommandProvider
{
    /**
     * The domain's commands a script may run.
     *
     * @return list<class-string<ScriptCommand>>
     */
    public function scriptCommands(): array;
}
