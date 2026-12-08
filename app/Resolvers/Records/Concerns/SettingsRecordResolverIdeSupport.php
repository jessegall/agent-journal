<?php

declare(strict_types=1);

namespace App\Resolvers\Records\Concerns;

use App\Records\Models\SettingsRecord;
use App\Resolvers\Records\SettingsRecordResolver;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of SettingsRecordResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait SettingsRecordResolverIdeSupport
{
    /**
     * @return class-string<SettingsRecord>
     */
    public static function modelClass(): string
    {
        return SettingsRecord::class;
    }

    /**
     * The SettingsRecord of the id; a missing one is refused by name.
     *
     * @return SettingsRecordResolver<SettingsRecord>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The SettingsRecord of the id, or none.
     *
     * @return SettingsRecordResolver<Option<SettingsRecord>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every SettingsRecord of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return SettingsRecordResolver<Collection<int, SettingsRecord>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
