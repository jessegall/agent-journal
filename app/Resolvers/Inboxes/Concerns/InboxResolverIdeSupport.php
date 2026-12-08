<?php

declare(strict_types=1);

namespace App\Resolvers\Inboxes\Concerns;

use App\Inboxes\Models\Inbox;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Illuminate\Support\Collection;
use PhpOption\None;
use PhpOption\Option;

/**
 * The reads by id of InboxResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait InboxResolverIdeSupport
{
    /**
     * @return class-string<Inbox>
     */
    public static function modelClass(): string
    {
        return Inbox::class;
    }

    /**
     * The Inbox of the id; a missing one is refused by name.
     *
     * @return InboxResolver<Inbox>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Inbox of the id, or none.
     *
     * @return InboxResolver<Option<Inbox>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Inbox of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return InboxResolver<Collection<int, Inbox>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
