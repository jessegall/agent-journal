<?php

declare(strict_types=1);

namespace App\Resolvers\Notifications\Concerns;

use App\Notifications\Models\NotificationScope;
use App\Resolvers\Notifications\NotificationScopeResolver;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of NotificationScopeResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait NotificationScopeResolverIdeSupport
{
    /**
     * @return class-string<NotificationScope>
     */
    public static function modelClass(): string
    {
        return NotificationScope::class;
    }

    /**
     * The NotificationScope of the id; a missing one is refused by name.
     *
     * @return NotificationScopeResolver<NotificationScope>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The NotificationScope of the id, or none.
     *
     * @return NotificationScopeResolver<Option<NotificationScope>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every NotificationScope of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return NotificationScopeResolver<Collection<int, NotificationScope>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
