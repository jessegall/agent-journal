<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support\Exceptions;

use LogicException;

/**
 * A command handler started a query on a model itself.
 *
 * @deprecated
 */
final class HandlerStartedQuery extends LogicException
{
    /**
     * @param  class-string  $handler
     * @param  class-string  $model
     */
    public static function on(string $handler, string $model): self
    {
        return new self("{$handler} starts a query on {$model}. Read it through a resolver or a relationship of a record it holds.");
    }
}
