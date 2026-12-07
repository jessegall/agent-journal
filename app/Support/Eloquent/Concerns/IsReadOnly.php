<?php

declare(strict_types=1);

namespace App\Support\Eloquent\Concerns;

use App\Support\Eloquent\Exceptions\ReadOnlyModelWritten;
use Illuminate\Database\Eloquent\Model;

/**
 * Refuses saves and deletes on a model that reads another model's table.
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
