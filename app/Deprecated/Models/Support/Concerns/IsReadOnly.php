<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support\Concerns;

use App\Deprecated\Models\Support\Exceptions\ReadOnlyModelWritten;
use Illuminate\Database\Eloquent\Model;

/**
 * Refuses saves and deletes on a model that reads another model's table.
 *
 * @mixin Model
 *
 * @deprecated
 */
trait IsReadOnly
{
    public static function bootIsReadOnly(): void
    {
        static::saving(static fn (Model $model) => throw ReadOnlyModelWritten::of($model));
        static::deleting(static fn (Model $model) => throw ReadOnlyModelWritten::of($model));
    }
}
