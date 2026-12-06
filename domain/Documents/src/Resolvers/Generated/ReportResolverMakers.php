<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers\Generated;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CallbackResolver;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\Contracts\RecordScope;
use App\Support\Resolver\Contracts\Resolver;
use App\Support\Resolver\Exceptions\ScopedModelMissing;
use App\Support\Resolver\RecordPage;
use Closure;
use Domain\Documents\Models\Report;
use Domain\Documents\Resolvers\ReportResolver;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The standard makers of ReportResolver, written by make:resolver: regenerating replaces this file and never the
 * resolver itself.
 *
 * @template T
 *
 * @phpstan-require-implements SubjectResolver<Report>
 *
 * @phpstan-type ReportRecordResult ReportResolver<Report>&RecordResolver<Report>
 * @phpstan-type ReportOptionResult ReportResolver<Option<Report>>&OptionResolver<Report>
 * @phpstan-type ReportCollectionResult ReportResolver<Collection<int, Report>>&CollectionResolver<Report>
 * @phpstan-type ReportPaginatorResult ReportResolver<LengthAwarePaginator<int, Report>>&PaginatorResolver<Report>
 */
trait ReportResolverMakers
{
    /**
     * @use ResolvesRecords<Report, ReportRecordResult, ReportOptionResult, ReportCollectionResult, ReportPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * @return ReportResolver<Report> & RecordResolver<Report>
     */
    protected static function scopeOneById(string $id): ReportResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ReportResolver<Option<Report>> & OptionResolver<Report>
     */
    protected static function scopeOptionalById(string $id): ReportResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalByIdReader($id));

        return $resolver->selecting(self::idSelection([$id]));
    }

    /**
     * @return ReportResolver<Collection<int, Report>> & CollectionResolver<Report>
     */
    protected static function scopeManyById(string ...$ids): ReportResolver&CollectionResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makeCollection(self::manyByIdReader($keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @return ReportResolver<LengthAwarePaginator<int, Report>> & PaginatorResolver<Report>
     */
    protected static function scopePageById(RecordPage $page, string ...$ids): ReportResolver&PaginatorResolver
    {
        $keys = self::keysOf($ids);
        $resolver = self::makePaginator(self::pageByIdReader($page, $keys));

        return $resolver->selecting(self::idSelection($keys));
    }

    /**
     * @param  (callable(JournalBuilder<Report>): mixed) | RecordScope<Report>  $scope
     * @return ReportResolver<Report> & RecordResolver<Report>
     */
    public static function oneInScope(callable|RecordScope $scope): ReportResolver&RecordResolver
    {
        $resolver = self::makeRecord(self::oneInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Report>): mixed) | RecordScope<Report>  $scope
     * @return ReportResolver<Option<Report>> & OptionResolver<Report>
     */
    public static function optionalInScope(callable|RecordScope $scope): ReportResolver&OptionResolver
    {
        $resolver = self::makeOption(self::optionalInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Report>): mixed) | RecordScope<Report>  $scope
     * @return ReportResolver<Collection<int, Report>> & CollectionResolver<Report>
     */
    public static function manyInScope(callable|RecordScope $scope): ReportResolver&CollectionResolver
    {
        $resolver = self::makeCollection(self::manyInScopeReader($scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * @param  (callable(JournalBuilder<Report>): mixed) | RecordScope<Report>  $scope
     * @return ReportResolver<LengthAwarePaginator<int, Report>> & PaginatorResolver<Report>
     */
    public static function pageInScope(
        RecordPage $page,
        callable|RecordScope $scope,
    ): ReportResolver&PaginatorResolver {
        $resolver = self::makePaginator(self::pageInScopeReader($page, $scope));

        return $resolver->selecting(self::scopeSelection($scope));
    }

    /**
     * The ids as the records hold them: lower-case, in their order.
     *
     * @param  array<string>  $ids
     * @return list<string>
     */
    private static function keysOf(array $ids): array
    {
        return array_values(array_map(strtolower(...), $ids));
    }

    /**
     * A resolver of Report records that reads them with the closure, given the subject's query.
     *
     * @param  Closure(JournalBuilder<Report>): mixed  $read
     */
    final protected static function reading(Closure $read): static
    {
        return new static()->withRead($read);
    }

    /**
     * @return class-string<Report>
     */
    public static function modelClass(): string
    {
        return Report::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(Report::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(Report::class);
    }

    /**
     * @param  Closure(JournalBuilder<Report>): Report  $read
     * @return ReportResolver<Report>&RecordResolver<Report>
     */
    protected static function makeRecord(Closure $read): ReportResolver&RecordResolver
    {
        $resolver = new
            /**
             * @extends ReportResolver<Report>
             *
             * @implements RecordResolver<Report>
             */
            class extends ReportResolver implements RecordResolver
            {
                final public function resolve(): Report
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Report>): Option<Report>  $read
     * @return ReportResolver<Option<Report>>&OptionResolver<Report>
     */
    protected static function makeOption(Closure $read): ReportResolver&OptionResolver
    {
        $resolver = new
            /**
             * @extends ReportResolver<Option<Report>>
             *
             * @implements OptionResolver<Report>
             */
            class extends ReportResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Report>): Collection<int, Report>  $read
     * @return ReportResolver<Collection<int, Report>>&CollectionResolver<Report>
     */
    protected static function makeCollection(Closure $read): ReportResolver&CollectionResolver
    {
        $resolver = new
            /**
             * @extends ReportResolver<Collection<int, Report>>
             *
             * @implements CollectionResolver<Report>
             */
            class extends ReportResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @param  Closure(JournalBuilder<Report>): LengthAwarePaginator<int, Report>  $read
     * @return ReportResolver<LengthAwarePaginator<int, Report>>&PaginatorResolver<Report>
     */
    protected static function makePaginator(Closure $read): ReportResolver&PaginatorResolver
    {
        $resolver = new
            /**
             * @extends ReportResolver<LengthAwarePaginator<int, Report>>
             *
             * @implements PaginatorResolver<Report>
             */
            class extends ReportResolver implements PaginatorResolver
            {
                final public function resolve(): LengthAwarePaginator
                {
                    return parent::resolve();
                }
            };

        return $resolver->withRead($read);
    }

    /**
     * @return Resolver<T>
     */
    protected function delegate(): Resolver
    {
        return new CallbackResolver($this->readVisible(...));
    }

    /**
     * @return T
     */
    private function readVisible(): mixed
    {
        $query = $this->readQuery(Report::query());

        return $this->readFrom($query);
    }
}
