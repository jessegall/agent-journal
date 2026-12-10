<?php

declare(strict_types=1);

namespace App\Support\Resolver\Contracts;

/**
 * A scope that takes its value from a source: a value of the entry, or a resolver of the record the value belongs to.
 *
 * @deprecated
 */
interface SourcedScope extends Scope
{
    public ScopeSource $source { get; }
}
