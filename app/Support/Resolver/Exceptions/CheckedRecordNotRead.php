<?php

declare(strict_types=1);

namespace App\Support\Resolver\Exceptions;

use LogicException;

/**
 * A class declares a check on a model that none of its resolvers reads, so the check has no scopes to look inside.
 */
final class CheckedRecordNotRead extends LogicException
{
    /**
     * @param  class-string  $class
     * @param  class-string  $model
     */
    private function __construct(public readonly string $class, public readonly string $model)
    {
        parent::__construct("{$class} checks {$model} but has no resolver for it.");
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
