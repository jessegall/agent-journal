<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver\Exceptions;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * A resolver was asked for a narrowing its model does not have: no scope marked #[ResolverNarrowing] or kept for
 * time, and no relation to a root model, of that name.
 *
 * @deprecated
 */
final class NarrowingUnknown extends LogicException
{
    /**
     * @param  class-string<Model>  $model
     */
    private function __construct(public readonly string $model, public readonly string $narrowing)
    {
        parent::__construct(class_basename($model)." has no narrowing {$narrowing}.");
    }

    /**
     * @param  class-string<Model>  $model
     */
    public static function on(string $model, string $narrowing): self
    {
        return new self($model, $narrowing);
    }
}
