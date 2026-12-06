<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use Illuminate\Database\Eloquent\Model;

/**
 * A subject that makes resolvers of one model's records, and names that model.
 *
 * @template T of Model
 */
interface RecordResolverFactory
{
    /**
     * @return class-string<T>
     */
    public static function modelClass(): string;
}
