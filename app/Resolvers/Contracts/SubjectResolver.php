<?php

declare(strict_types=1);

namespace App\Resolvers\Contracts;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\Contracts\RecordScope;
use App\Support\Resolver\RecordPage;
use Illuminate\Database\Eloquent\Model;

/**
 * A model's subject resolver, which reads its records in a scope: one, optional, many and page. Its makers, by id
 * included, are called by name and read the records a scope picks out.
 *
 * @template M of Model
 */
interface SubjectResolver
{
    /**
     * @return class-string<M>
     */
    public static function modelClass(): string;

    /**
     * The first record of the scope; an empty scope is refused by name.
     *
     * @param  (callable(JournalBuilder<M>): mixed) | RecordScope<M>  $scope
     * @return RecordResolver<M>
     */
    public static function oneInScope(callable|RecordScope $scope): RecordResolver;

    /**
     * The first record of the scope, or none.
     *
     * @param  (callable(JournalBuilder<M>): mixed) | RecordScope<M>  $scope
     * @return OptionResolver<M>
     */
    public static function optionalInScope(callable|RecordScope $scope): OptionResolver;

    /**
     * Every record of the scope, in its order.
     *
     * @param  (callable(JournalBuilder<M>): mixed) | RecordScope<M>  $scope
     * @return CollectionResolver<M>
     */
    public static function manyInScope(callable|RecordScope $scope): CollectionResolver;

    /**
     * One page of the records of the scope, in its order.
     *
     * @param  (callable(JournalBuilder<M>): mixed) | RecordScope<M>  $scope
     * @return PaginatorResolver<M>
     */
    public static function pageInScope(RecordPage $page, callable|RecordScope $scope): PaginatorResolver;
}
