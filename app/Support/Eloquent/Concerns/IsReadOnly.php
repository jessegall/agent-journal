<?php

declare(strict_types=1);

namespace App\Support\Eloquent\Concerns;

use App\Support\Eloquent\Exceptions\ReadOnlyModelWritten;
use Illuminate\Database\Eloquent\Model;

/**
 * A model that only reads: saving or deleting it is refused. For a model that views another model's table, such as a
 * chat over its inbox, so the record changes only through its owner.
 *
 * @mixin Model
 */
trait IsReadOnly
{
    public static function bootIsReadOnly(): void
    {
        static::saving(static fn (Model $model) => throw ReadOnlyModelWritten::of($model));
        static::deleting(static fn (Model $model) => throw ReadOnlyModelWritten::of($model));
    }
}
