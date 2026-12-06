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
 * A model's subject resolver, which offers every way of reading its records: one, optional, many and page, each by id
 * and in a scope.
 *
 * @template M of Model
 */
interface SubjectResolver
{
    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return RecordResolver<M>
     */
    public static function oneById(string $id): RecordResolver;

    /**
     * The record of the id, or none.
     *
     * @return OptionResolver<M>
     */
    public static function optionalById(string $id): OptionResolver;

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @return CollectionResolver<M>
     */
    public static function manyById(string ...$ids): CollectionResolver;

    /**
     * One page of the records of the ids; a missing one is refused by name.
     *
     * @return PaginatorResolver<M>
     */
    public static function pageById(RecordPage $page, string ...$ids): PaginatorResolver;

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
