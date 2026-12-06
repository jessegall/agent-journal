<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use Illuminate\Database\Eloquent\Model;
use PhpOption\Option;

/**
 * A record resolver that resolves the record, or none when it is absent and answers
 * whether a record with that key is among what it resolves.
 *
 * @template T of Model
 *
 * @extends Resolver<Option<T>>
 */
interface OptionResolver extends Resolver
{
    public function holds(string $id): bool;

    /**
     * @return Option<T>
     */
    public function resolve(): Option;
}
