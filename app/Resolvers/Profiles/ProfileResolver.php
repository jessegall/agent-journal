<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles;

use App\Profiles\Models\Profile;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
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
 * The Profile records a caller may read: every method reads within them.
 *
 * @template T
 *
 * @extends ModelResolver<T>
 *
 * @phpstan-type ProfileRecordResult ProfileResolver<Profile>&RecordResolver<Profile>
 * @phpstan-type ProfileOptionResult ProfileResolver<Option<Profile>>&OptionResolver<Profile>
 * @phpstan-type ProfileCollectionResult ProfileResolver<Collection<int, Profile>>&CollectionResolver<Profile>
 * @phpstan-type ProfilePaginatorResult ProfileResolver<LengthAwarePaginator<int, Profile>>&PaginatorResolver<Profile>
 *
 * @implements ResolvesRecordsContract<Profile>
 */
abstract class ProfileResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ResolvesRecords<Profile, ProfileRecordResult, ProfileOptionResult, ProfileCollectionResult, ProfilePaginatorResult>
     */
    use ResolvesRecords;

    /**
     * The read is given the Profile records the caller may read.
     *
     * @param  Closure(JournalBuilder<Profile>): T  $read
     */
    private function __construct(private readonly Closure $read) {}

    /**
     * @return class-string<Profile>
     */
    public static function modelClass(): string
    {
        return Profile::class;
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(Profile::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(Profile::class);
    }

    /**
     * @param  Closure(JournalBuilder<Profile>): Profile  $read
     * @return ProfileResolver<Profile>&RecordResolver<Profile>
     */
    protected static function makeRecord(Closure $read): ProfileResolver&RecordResolver
    {
        return new
            /**
             * @extends ProfileResolver<Profile>
             *
             * @implements RecordResolver<Profile>
             */
            class($read) extends ProfileResolver implements RecordResolver
            {
                final public function resolve(): Profile
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<Profile>): Option<Profile>  $read
     * @return ProfileResolver<Option<Profile>>&OptionResolver<Profile>
     */
    protected static function makeOption(Closure $read): ProfileResolver&OptionResolver
    {
        return new
            /**
             * @extends ProfileResolver<Option<Profile>>
             *
             * @implements OptionResolver<Profile>
             */
            class($read) extends ProfileResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<Profile>): Collection<int, Profile>  $read
     * @return ProfileResolver<Collection<int, Profile>>&CollectionResolver<Profile>
     */
    protected static function makeCollection(Closure $read): ProfileResolver&CollectionResolver
    {
        return new
            /**
             * @extends ProfileResolver<Collection<int, Profile>>
             *
             * @implements CollectionResolver<Profile>
             */
            class($read) extends ProfileResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<Profile>): LengthAwarePaginator<int, Profile>  $read
     * @return ProfileResolver<LengthAwarePaginator<int, Profile>>&PaginatorResolver<Profile>
     */
    protected static function makePaginator(Closure $read): ProfileResolver&PaginatorResolver
    {
        return new
            /**
             * @extends ProfileResolver<LengthAwarePaginator<int, Profile>>
             *
             * @implements PaginatorResolver<Profile>
             */
            class($read) extends ProfileResolver implements PaginatorResolver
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
        return ($this->read)(Profile::query());
    }
}
