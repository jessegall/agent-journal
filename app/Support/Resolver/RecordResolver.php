<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use Illuminate\Database\Eloquent\Model;

/**
 * A record resolver that resolves the one record and answers
 * whether a record with that key is among what it resolves.
 *
 * @template-covariant T of Model
 *
 * @extends Resolver<T>
 */
interface RecordResolver extends Resolver
{
    public function holds(string $id): bool;

    /**
     * @return T
     */
    public function resolve(): Model;
}
