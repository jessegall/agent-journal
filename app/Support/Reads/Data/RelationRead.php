<?php

declare(strict_types=1);

namespace App\Support\Reads\Data;

use App\Support\BoundedReadBuilder;
use Closure;
use Illuminate\Database\Eloquent\Relations\Relation;
use Spatie\LaravelData\Dto;

/**
 * How many rows of a to-many relation an eager load reads: all of them up to a declared most.
 */
final class RelationRead extends Dto
{
    private function __construct(public readonly int $max) {}

    public static function complete(int $max): self
    {
        return new self($max);
    }

    /**
     * The eager-load constraint that declares this read on the relation's query.
     *
     * @return Closure(Relation<*, *, *>): void
     */
    public function constraint(): Closure
    {
        return function (Relation $relation): void {
            $query = $relation->getQuery();

            if ($query instanceof BoundedReadBuilder) {
                $query->readRelationCompletely($this->max);
            }
        };
    }
}
