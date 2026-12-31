<?php

declare(strict_types=1);

namespace Domain\Toolkits\Support;

use Illuminate\Contracts\Cache\Repository;

/**
 * Keeps which images the last install or update could not build and has no fitting build for.
 */
final readonly class OutdatedImages
{
    private const string ENTRY = 'toolkits.outdated-images';

    public function __construct(private Repository $cache) {}

    /**
     * Keeps these in place of the ones kept before.
     *
     * @param  list<string>  $imageIds
     */
    public function keep(array $imageIds): void
    {
        $this->cache->forever(self::ENTRY, $imageIds);
    }

    /**
     * The ids of the images kept.
     *
     * @return list<string>
     */
    public function ids(): array
    {
        return $this->cache->get(self::ENTRY, []);
    }
}
