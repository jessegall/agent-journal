<?php

declare(strict_types=1);

namespace App\Resolvers\Contracts;

use App\Support\Resolver\PaginationResolver;
use App\Support\Resolver\RecordPage;
use Illuminate\Database\Eloquent\Model;

/**
 * A subject that resolves one page of the records of the ids; a missing one is refused by name.
 *
 * @template M of Model
 */
interface ResolvesPageById
{
    /**
     * @return PaginationResolver<M>
     */
    public static function pageById(RecordPage $page, string ...$ids): PaginationResolver;
}
