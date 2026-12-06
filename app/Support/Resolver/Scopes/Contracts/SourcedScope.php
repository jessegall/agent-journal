<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes\Contracts;

use Illuminate\Database\Eloquent\Model;

/**
 * A scope that takes its value from a source: a value of the entry, or a resolver of the record the value belongs to.
 */
interface SourcedScope extends Scope
{
    public ScopeSource $source { get; }

    /**
     * Whether a resolver of this model can give the scope its value; a scope that takes only plain values takes none.
     *
     * @param  class-string<Model>  $model
     */
    public function acceptsSourceOf(string $model): bool;
}
