<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers\Concerns;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of ChatResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait ChatResolverIdeSupport
{
    /**
     * @return class-string<Chat>
     */
    public static function modelClass(): string
    {
        return Chat::class;
    }

    /**
     * The Chat of the id; a missing one is refused by name.
     *
     * @return ChatResolver<Chat>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Chat of the id, or none.
     *
     * @return ChatResolver<Option<Chat>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Chat of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return ChatResolver<Collection<int, Chat>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
