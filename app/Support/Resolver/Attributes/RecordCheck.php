<?php

declare(strict_types=1);

namespace App\Support\Resolver\Attributes;

use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\Scopes\PredicateScope;
use Illuminate\Database\Eloquent\Model;

/**
 * A check a class declares above itself, beside its scopes: a record of the model must be there inside the class's
 * scopes, and inside the model's named condition when one is given, before the class runs.
 */
abstract readonly class RecordCheck
{
    /**
     * @var list<mixed>
     */
    private array $arguments;

    /**
     * @param  class-string<Model>  $model
     * @param  string|null  $predicate  a condition the model declares; an argument may be a Bind
     */
    public function __construct(public string $model, private string|null $predicate = null, mixed ...$arguments)
    {
        $this->arguments = array_values($arguments);
    }

    /**
     * The scope of the named condition, none without one.
     *
     * @return list<Scope>
     */
    public function scopes(): array
    {
        if ($this->predicate === null) {
            return [];
        }

        return [new PredicateScope($this->predicate, ...$this->arguments)];
    }
}
