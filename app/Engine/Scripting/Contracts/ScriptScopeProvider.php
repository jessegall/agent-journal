<?php

declare(strict_types=1);

namespace App\Engine\Scripting\Contracts;

/**
 * A domain that adds scopes a script can run in.
 */
interface ScriptScopeProvider
{
    /**
     * The domain's scopes.
     *
     * @return list<class-string<ScriptScope>>
     */
    public function scriptScopes(): array;
}
