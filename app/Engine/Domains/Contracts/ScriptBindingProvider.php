<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

/**
 * A domain whose records scripts can belong to.
 */
interface ScriptBindingProvider
{
    /**
     * The kinds of record the domain's scripts can belong to.
     *
     * @return list<class-string<ScriptBinding>>
     */
    public function scriptBindings(): array;
}
