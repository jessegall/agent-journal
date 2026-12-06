<?php

declare(strict_types=1);

namespace App\Resolvers\Access;

use App\Access\Models\User;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Concerns\ResolvesRecords;
use App\Resolvers\Contracts\ResolvesManyById;
use App\Resolvers\Contracts\ResolvesManyInScope;
use App\Resolvers\Contracts\ResolvesOneById;
use App\Resolvers\Contracts\ResolvesOneInScope;
use App\Resolvers\Contracts\ResolvesOptionalById;
use App\Resolvers\Contracts\ResolvesOptionalInScope;
use App\Resolvers\Contracts\ResolvesPageById;
use App\Resolvers\Contracts\ResolvesPageInScope;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CallbackResolver;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\CurrentRecordResolverFactory;
use App\Support\Resolver\Exceptions\ScopedModelMissing;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginationResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\Resolver;
use Closure;
use Exception;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\None;
use PhpOption\Option;

/**
 * The user records the signed-in user may read, which is only their own: every maker reads within that, and current()
 * resolves the signed-in user, or none for a guest.
 *
 * @template T
 *
 * @extends ModelResolver<T>
 *
 * @implements CurrentRecordResolverFactory<User>
 * @implements ResolvesOneById<User>
 * @implements ResolvesOptionalById<User>
 * @implements ResolvesManyById<User>
 * @implements ResolvesPageById<User>
 * @implements ResolvesOneInScope<User>
 * @implements ResolvesOptionalInScope<User>
 * @implements ResolvesManyInScope<User>
 * @implements ResolvesPageInScope<User>
 */
abstract class UserResolver extends ModelResolver implements
    CurrentRecordResolverFactory,
    ResolvesManyById,
    ResolvesManyInScope,
    ResolvesOneById,
    ResolvesOneInScope,
    ResolvesOptionalById,
    ResolvesOptionalInScope,
    ResolvesPageById,
    ResolvesPageInScope
{
    /**
     * @use ResolvesRecords<User,
     *     UserResolver<User>&RecordResolver<User>,
     *     UserResolver<Option<User>>&OptionResolver<User>,
     *     UserResolver<Collection<int, User>>&CollectionResolver<User>,
     *     UserResolver<LengthAwarePaginator<int, User>>&PaginationResolver<User>
     * >
     */
    use ResolvesRecords;

    /**
     * The read is given the users the signed-in user may read, and the signed-in user.
     *
     * @param  Closure(JournalBuilder<User>, User|null): T  $read
     */
    private function __construct(private readonly Closure $read) {}

    /**
     * @return class-string<User>
     */
    public static function modelClass(): string
    {
        return User::class;
    }

    /**
     * @return UserResolver<Option<User>>&OptionResolver<User>
     */
    public static function current(): UserResolver&OptionResolver
    {
        return new
            /**
             * @extends UserResolver<Option<User>>
             *
             * @implements OptionResolver<User>
             */
            class(self::signedInUser(...)) extends UserResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    protected static function missing(string $id): Exception
    {
        return ModelMissing::for(User::class, $id);
    }

    protected static function missingInScope(): Exception
    {
        return ScopedModelMissing::for(User::class);
    }

    /**
     * @param  Closure(JournalBuilder<User>): User  $read
     * @return UserResolver<User>&RecordResolver<User>
     */
    protected static function makeRecord(Closure $read): UserResolver&RecordResolver
    {
        return new
            /**
             * @extends UserResolver<User>
             *
             * @implements RecordResolver<User>
             */
            class($read) extends UserResolver implements RecordResolver
            {
                final public function resolve(): User
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<User>): Option<User>  $read
     * @return UserResolver<Option<User>>&OptionResolver<User>
     */
    protected static function makeOption(Closure $read): UserResolver&OptionResolver
    {
        return new
            /**
             * @extends UserResolver<Option<User>>
             *
             * @implements OptionResolver<User>
             */
            class($read) extends UserResolver implements OptionResolver
            {
                final public function resolve(): Option
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<User>): Collection<int, User>  $read
     * @return UserResolver<Collection<int, User>>&CollectionResolver<User>
     */
    protected static function makeCollection(Closure $read): UserResolver&CollectionResolver
    {
        return new
            /**
             * @extends UserResolver<Collection<int, User>>
             *
             * @implements CollectionResolver<User>
             */
            class($read) extends UserResolver implements CollectionResolver
            {
                final public function resolve(): Collection
                {
                    return parent::resolve();
                }
            };
    }

    /**
     * @param  Closure(JournalBuilder<User>): LengthAwarePaginator<int, User>  $read
     * @return UserResolver<LengthAwarePaginator<int, User>>&PaginationResolver<User>
     */
    protected static function makePagination(Closure $read): UserResolver&PaginationResolver
    {
        return new
            /**
             * @extends UserResolver<LengthAwarePaginator<int, User>>
             *
             * @implements PaginationResolver<User>
             */
            class($read) extends UserResolver implements PaginationResolver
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
     * The signed-in user read again, so a user removed since signing in is none; a guest is none without a query.
     *
     * @param  JournalBuilder<User>  $visible
     * @return Option<User>
     */
    private static function signedInUser(JournalBuilder $visible, User|null $signedIn): Option
    {
        if ($signedIn === null) {
            return None::create();
        }

        return $visible->option();
    }

    /**
     * @return T
     */
    private function readVisible(Guard $guard): mixed
    {
        $signedIn = $guard->user();

        if (! $signedIn instanceof User) {
            return ($this->read)(User::query()->whereKey([]), null);
        }

        return ($this->read)(User::query()->whereKey($signedIn->id), $signedIn);
    }
}
