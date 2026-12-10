<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver\Exceptions;

use Illuminate\Database\Eloquent\Model;
use RuntimeException;

/**
 * A resolver that must find one record found none in its scope. It knows nothing of commands: the bus turns it into a
 * refusal.
 *
 * @deprecated
 */
final class ScopedModelMissing extends RuntimeException
{
    /**
     * @param  class-string<Model>  $model
     */
    private function __construct(public readonly string $model)
    {
        parent::__construct(class_basename($model).' has no record in this scope.');
    }

    /**
     * @param  class-string<Model>  $model
     */
    public static function for(string $model): self
    {
        return new self($model);
    }
}
