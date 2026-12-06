<?php

declare(strict_types=1);

namespace App\Resolvers\Contracts;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\PaginatorResolver;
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
     * @param  (callable(JournalBuilder<M>): mixed) | RecordScope<M>  $scope
     * @return PaginatorResolver<M>
     */
    public static function pageInScope(RecordPage $page, callable|RecordScope $scope): PaginatorResolver;
}
