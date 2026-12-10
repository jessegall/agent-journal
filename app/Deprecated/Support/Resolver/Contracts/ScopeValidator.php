<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver\Contracts;

/**
 * Validates the scopes a read declares, in one respect, before anything reads with them.
 *
 * @deprecated
 */
interface ScopeValidator
{
    /**
     * @param  list<Scope | class-string<Scope>>  $scopes  a scope given by its class name is made without arguments
     * @return list<Scope> the scopes as objects, each one valid
     */
    public function validate(array $scopes): array;
}
