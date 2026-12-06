<?php

declare(strict_types=1);

namespace App\Support\Resolver\Contracts;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * A record resolver that resolves the records, in a list.
 *
 * @template T of Model
 *
 * @extends RecordsResolver<Collection<int, T>>
 */
interface CollectionResolver extends RecordsResolver
{
    /**
     * @return Collection<int, T>
     */
    public function resolve(): Collection;
}
