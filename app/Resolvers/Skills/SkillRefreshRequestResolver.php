<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Skills\Models\SkillRefreshRequest;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CallbackResolver;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\Exceptions\ScopedModelMissing;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\Resolver;
use Closure;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SkillRefreshRequest records a caller may read: every method reads within them.
 *
 * @template T
 *
 * @extends ModelResolver<T>
 *
 * @phpstan-type SkillRefreshRequestRecordResult SkillRefreshRequestResolver<SkillRefreshRequest>&RecordResolver<SkillRefreshRequest>
 * @phpstan-type SkillRefreshRequestOptionResult SkillRefreshRequestResolver<Option<SkillRefreshRequest>>&OptionResolver<SkillRefreshRequest>
 * @phpstan-type SkillRefreshRequestCollectionResult SkillRefreshRequestResolver<Collection<int, SkillRefreshRequest>>&CollectionResolver<SkillRefreshRequest>
 * @phpstan-type SkillRefreshRequestPaginatorResult SkillRefreshRequestResolver<LengthAwarePaginator<int, SkillRefreshRequest>>&PaginatorResolver<SkillRefreshRequest>
 *
 * @implements ResolvesRecordsContract<SkillRefreshRequest>
 */
abstract class SkillRefreshRequestResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ResolvesRecords<SkillRefreshRequest, SkillRefreshRequestRecordResult, SkillRefreshRequestOptionResult, SkillRefreshRequestCollectionResult, SkillRefreshRequestPaginatorResult>
     */
    use ResolvesRecords;

    /**
     * The read is given the SkillRefreshRequest records the caller may read.
     *
     * @param  Closure(JournalBuilder<SkillRefreshRequest>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

    /**
     * @return class-string<SkillRefreshRequest>
     */
    public static function modelClass(): string
    {
        return SkillRefreshRequest::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(SkillRefreshRequest::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(SkillRefreshRequest::class);
    }

    /**
     * @param  Closure(JournalBuilder<SkillRefreshRequest>): SkillRefreshRequest  $read
     * @return SkillRefreshRequestResolver<SkillRefreshRequest>&RecordResolver<SkillRefreshRequest>
     */
    protected static function makeRecord(Closure $read): SkillRefreshRequestResolver&RecordResolver
    {
        return new
            /**
             * @extends SkillRefreshRequestResolver<SkillRefreshRequest>
             *
             * @implements RecordResolver<SkillRefreshRequest>
             */
            class($read) extends SkillRefreshRequestResolver implements RecordResolver
            {
                final public function resolve(): SkillRefreshRequest
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<SkillRefreshRequest>): Option<SkillRefreshRequest>  $read
     * @return SkillRefreshRequestResolver<Option<SkillRefreshRequest>>&OptionResolver<SkillRefreshRequest>
     */
    protected static function makeOption(Closure $read): SkillRefreshRequestResolver&OptionResolver
    {
        return new
            /**
             * @extends SkillRefreshRequestResolver<Option<SkillRefreshRequest>>
             *
             * @implements OptionResolver<SkillRefreshRequest>
             */
            class($read) extends SkillRefreshRequestResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<SkillRefreshRequest>): Collection<int, SkillRefreshRequest>  $read
     * @return SkillRefreshRequestResolver<Collection<int, SkillRefreshRequest>>&CollectionResolver<SkillRefreshRequest>
     */
    protected static function makeCollection(Closure $read): SkillRefreshRequestResolver&CollectionResolver
    {
        return new
            /**
             * @extends SkillRefreshRequestResolver<Collection<int, SkillRefreshRequest>>
             *
             * @implements CollectionResolver<SkillRefreshRequest>
             */
            class($read) extends SkillRefreshRequestResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<SkillRefreshRequest>): LengthAwarePaginator<int, SkillRefreshRequest>  $read
     * @return SkillRefreshRequestResolver<LengthAwarePaginator<int, SkillRefreshRequest>>&PaginatorResolver<SkillRefreshRequest>
     */
    protected static function makePaginator(Closure $read): SkillRefreshRequestResolver&PaginatorResolver
    {
        return new
            /**
             * @extends SkillRefreshRequestResolver<LengthAwarePaginator<int, SkillRefreshRequest>>
             *
             * @implements PaginatorResolver<SkillRefreshRequest>
             */
            class($read) extends SkillRefreshRequestResolver implements PaginatorResolver
            {
                final public function resolve(): LengthAwarePaginator
                {
                    return parent::resolve();
                }
            };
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
        return ($this->read)(SkillRefreshRequest::query());
    }
}
