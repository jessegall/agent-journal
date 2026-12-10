<?php

declare(strict_types=1);

namespace Tests\Architecture\Support\EntryPoints;

use App\Deprecated\Http\Pages\AppContext\AppContextData;

/**
 * Every read a test is written for: the reader of each declared loader and each class of READ_ENTRIES, which builds
 * what every page reads, each tested in the reads folder of core or of its domain.
 */
final readonly class LoaderEntryList
{
    /**
     * The classes that read for every page without being a loader's reader.
     *
     * @var list<class-string>
     */
    public const array READ_ENTRIES = [
        AppContextData::class,
    ];

    /**
     * @return list<EntryPoint>
     */
    public function entries(): array
    {
        return array_map(self::entryOf(...), self::READ_ENTRIES);
    }

    /**
     * The read entry of one class, tested anywhere in the reads folder of core or of its domain.
     *
     * @param  class-string  $class
     */
    public static function entryOf(string $class): EntryPoint
    {
        return new EntryPoint(EntryType::Read, $class, EntryPoint::folderOf($class, EntryType::Read));
    }
}
