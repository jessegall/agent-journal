<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * A record resolver that resolves the records, in a list and answers
 * whether a record with that key is among what it resolves.
 *
 * @template T of Model
 *
 * @extends Resolver<Collection<int, T>>
 */
interface CollectionResolver extends Resolver
{
    public function holds(string $id): bool;

    /**
     * @return Collection<int, T>
     */
    public function resolve(): Collection;
}
