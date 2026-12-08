<?php

declare(strict_types=1);

namespace App\Resolvers\Notifications;

use App\Notifications\Models\NotificationOccurrence;
use App\Resolvers\Notifications\Scopes\NotificationOccurrenceResolverScopes;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The NotificationOccurrence records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, NotificationOccurrence>
 */
class NotificationOccurrenceResolver extends ModelResolver
{
    use NotificationOccurrenceResolverScopes;

    /**
     * @return class-string<NotificationOccurrence>
     */
    public static function modelClass(): string
    {
        return NotificationOccurrence::class;
    }

    /**
     * The NotificationOccurrence of the id; a missing one is refused by name.
     *
     * @return NotificationOccurrenceResolver<NotificationOccurrence>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The NotificationOccurrence of the id, or none.
     *
     * @return NotificationOccurrenceResolver<Option<NotificationOccurrence>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every NotificationOccurrence of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return NotificationOccurrenceResolver<Collection<int, NotificationOccurrence>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
