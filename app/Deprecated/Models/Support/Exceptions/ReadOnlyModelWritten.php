<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support\Exceptions;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * A read-only model was saved or deleted.
 *
 * @deprecated
 */
final class ReadOnlyModelWritten extends LogicException
{
    public static function of(Model $model): self
    {
        $class = $model::class;

        return new self("{$class} is read only. Change the record through the model that owns its table.");
    }
}
