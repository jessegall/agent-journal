<?php

declare(strict_types=1);

namespace App\Http\Attributes;

use App\Engine\Reflection\Reflector;
use App\Http\Pages\Contracts\ScopeValue;
use Attribute;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Narrows every list of a model on a page, and on the pages that extend it, through one of the model's own scopes,
 * given a value the page has at hand, such as a record its route names.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final readonly class Scoped
{
    /**
     * @param  class-string  $model  the model whose reads the scope narrows
     * @param  string  $scope  the name of a scope the model declares, or `whereKey` for the records of a list of ids
     * @param  ScopeValue  $value
     */
    public function __construct(public string $model, public string $scope, public ScopeValue $value) {}

    /**
     * Applies the scope to the query when the query reads the scoped model.
     *
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     * @param  Request  $request
     */
    public function applyTo(Builder $query, Request $request): void
    {
        if (! Reflector::of($this->model)->isInstance($query->getModel())) {
            return;
        }

        $value = $this->value->of($request, Container::getInstance());

        $query->{$this->scope}($value);
    }
}
