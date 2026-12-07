<?php

declare(strict_types=1);

namespace App\Support\Resolver\Attributes;

use App\Support\Resolver\Contracts\Scope;
use Attribute;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * A class runs only when a record of the model is there inside the class's scopes. Without one the class does nothing,
 * or throws what its second argument names: an exception class, or a callable that throws or returns one.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final readonly class Requires
{
    /**
     * @var list<Scope>
     */
    private array $scopes;

    /**
     * @param  class-string<Model>  $model
     * @param  class-string<Throwable>|Closure|null  $otherwise  what a missing record leads to
     * @param  Scope|list<Scope>  $scope  what the record must also be inside
     */
    public function __construct(
        public string $model,
        private string|Closure|null $otherwise = null,
        Scope|array $scope = [],
    ) {
        $this->scopes = is_array($scope) ? $scope : [$scope];
    }

    /**
     * @return list<Scope>
     */
    public function scopes(): array
    {
        return $this->scopes;
    }

    /**
     * Throws what the class named for a missing record; returns when it named nothing or its callable threw nothing.
     *
     * @throws Throwable
     */
    public function fail(): void
    {
        $otherwise = $this->otherwise;

        if (is_string($otherwise)) {
            throw new $otherwise();
        }

        $thrown = $otherwise instanceof Closure ? $otherwise() : null;

        if ($thrown instanceof Throwable) {
            throw $thrown;
        }
    }
}
