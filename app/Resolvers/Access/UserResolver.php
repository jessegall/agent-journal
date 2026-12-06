<?php

declare(strict_types=1);

namespace App\Resolvers\Access;

use App\Access\Models\User;
use App\Resolvers\Access\Generated\UserResolverMakers;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Closure;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The user records the signed-in user may read, which is only their own: every method reads within that.
 * AuthenticatedUserResolver extends it for the signed-in user.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<User>
 *
 * @method static ScopedRecords<User, UserResolver<User> & RecordResolver<User>, UserResolver<Option<User>> & OptionResolver<User>, UserResolver<Collection<int, User>> & CollectionResolver<User>, UserResolver<LengthAwarePaginator<int, User>> & PaginatorResolver<User>> withEmail(string $email)
 */
class UserResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use UserResolverMakers<T>
     */
    use UserResolverMakers;

    /**
     * The read is given the users the signed-in user may read, and the signed-in user.
     *
     * @param  Closure(JournalBuilder<User>, User|null): T  $read
     */
    protected function __construct(private readonly Closure $read) {}

    /**
     * @param  Closure(JournalBuilder<User>, User|null): Option<User>  $read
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

    /**
     * The user with this email; a missing one fails the read.
     *
     * @return ScopedRecords<User, UserResolver<User> & RecordResolver<User>, UserResolver<Option<User>> & OptionResolver<User>, UserResolver<Collection<int, User>> & CollectionResolver<User>, UserResolver<LengthAwarePaginator<int, User>> & PaginatorResolver<User>>
     */
    protected static function scopeWithEmail(string $email): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withEmail($email));
    }
}
