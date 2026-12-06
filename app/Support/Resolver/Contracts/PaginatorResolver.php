<?php

declare(strict_types=1);

namespace App\Support\Resolver\Contracts;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * A record resolver that resolves one page of the records.
 *
 * @template T of Model
 *
 * @extends RecordsResolver<LengthAwarePaginator<int, T>>
 */
interface PaginatorResolver extends RecordsResolver
{
    /**
     * @return LengthAwarePaginator<int, T>
     */
    public function resolve(): LengthAwarePaginator;
}
