<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * A record resolver that resolves one page of the records and answers
 * whether a record with that key is among what it resolves.
 *
 * @template T of Model
 *
 * @extends Resolver<LengthAwarePaginator<int, T>>
 */
interface PaginationResolver extends Resolver
{
    public function holds(string $id): bool;

    /**
     * @return LengthAwarePaginator<int, T>
     */
    public function resolve(): LengthAwarePaginator;
}
