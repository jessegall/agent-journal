<?php

declare(strict_types=1);

namespace App\Http\Filters;

use App\Engine\Reflection\Reflector;
use App\Http\Attributes\Scoped;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * The scopes a list page and the pages it extends declare, each with its value from the request.
 */
final class ListScopes
{
    /**
     * The value of each scope that narrowed a read, by the position of the scope, so it is worked out once.
     *
     * @var array<int, mixed>
     */
    private array $values = [];

    /**
     * @param  list<Scoped>  $scopes
     * @param  Request  $request
     */
    private function __construct(private readonly array $scopes, private readonly Request $request) {}

    /**
     * The scopes the page declares.
     *
     * @param  class-string  $page
     * @param  Request  $request
     * @return self
     */
    public static function ofPage(string $page, Request $request): self
    {
        return new self(Reflector::of($page)->inheritedAttributes(Scoped::class), $request);
    }

    /**
     * Gives the query narrowed to the records the page is about.
     *
     * @template TRecords of Builder<covariant Model>
     *
     * @param  TRecords  $query
     * @return TRecords
     */
    public function applyTo(Builder $query): Builder
    {
        foreach ($this->scopes as $position => $scope) {
            if ($scope->narrows($query)) {
                $scope->applyTo($query, $this->values[$position] ??= $scope->valueIn($this->request));
            }
        }

        return $query;
    }
}
