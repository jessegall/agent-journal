<?php

declare(strict_types=1);

namespace App\Resolvers\Contracts;

use App\Support\Resolver\PaginationResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\RecordScope;
use Illuminate\Database\Eloquent\Model;

/**
 * A subject that resolves one page of the records of the scope, in its order.
 *
 * @template M of Model
 */
interface ResolvesPageInScope
{
    /**
     * @param  RecordScope<M>  $scope
     * @return PaginationResolver<M>
     */
    public static function pageInScope(RecordScope $scope, RecordPage $page): PaginationResolver;
}
