<?php

declare(strict_types=1);

namespace App\Support\Resolver\Exceptions;

use LogicException;

/**
 * A class validates a model that none of its resolvers reads, so there are no scopes to look inside.
 */
final class ValidatedRecordNotRead extends LogicException
{
    /**
     * @param  class-string  $class
     * @param  class-string  $model
     */
    private function __construct(public readonly string $class, public readonly string $model)
    {
        parent::__construct("{$class} validates {$model} but has no resolver for it.");
    }

    /**
     * @param  class-string  $class
     * @param  class-string  $model
     */
    public static function for(string $class, string $model): self
    {
        return new self($class, $model);
    }
}
