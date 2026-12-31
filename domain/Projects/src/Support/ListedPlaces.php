<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use Domain\Projects\Dto\FilesPlace;
use Illuminate\Cache\Repository;

/**
 * Remembers where a reader may hold a list of names, for as long as one stays without a question.
 */
final readonly class ListedPlaces
{
    private const int SECONDS = 900;

    private const string ANY = 'projects.listed-places';

    public function __construct(private Repository $cache) {}

    /**
     * Notes that the files of the place were searched just now.
     */
    public function note(FilesPlace $place): void
    {
        $this->cache->put(self::ANY, true, self::SECONDS);
        $this->cache->put(self::nameOf($place), true, self::SECONDS);
    }

    /**
     * Whether the files of any place were searched lately.
     */
    public function hasAny(): bool
    {
        return $this->cache->has(self::ANY);
    }

    /**
     * Whether the files of this place were searched lately.
     */
    public function has(FilesPlace $place): bool
    {
        return $this->cache->has(self::nameOf($place));
    }

    /**
     * The name under which the cache holds that the place was searched.
     */
    private static function nameOf(FilesPlace $place): string
    {
        return self::ANY.":{$place->key()}";
    }
}
