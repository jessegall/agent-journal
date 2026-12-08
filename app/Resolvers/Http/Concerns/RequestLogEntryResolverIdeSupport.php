<?php

declare(strict_types=1);

namespace App\Resolvers\Http\Concerns;

use App\Http\Models\RequestLogEntry;
use App\Resolvers\Http\RequestLogEntryResolver;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of RequestLogEntryResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait RequestLogEntryResolverIdeSupport
{
    /**
     * @return class-string<RequestLogEntry>
     */
    public static function modelClass(): string
    {
        return RequestLogEntry::class;
    }

    /**
     * The RequestLogEntry of the id; a missing one is refused by name.
     *
     * @return RequestLogEntryResolver<RequestLogEntry>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The RequestLogEntry of the id, or none.
     *
     * @return RequestLogEntryResolver<Option<RequestLogEntry>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every RequestLogEntry of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return RequestLogEntryResolver<Collection<int, RequestLogEntry>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
