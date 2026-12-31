<?php

declare(strict_types=1);

namespace Domain\Code\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Code\Data\CodeSearchData;
use Domain\Projects\Dto\FilesPlace;
use Illuminate\Cache\Repository;

/**
 * Keeps what each person searches for now in a place, for the short while it takes to answer. A newer search takes the
 * place of the one before it.
 */
final readonly class ProjectSearches
{
    private const int SECONDS = 120;

    public function __construct(private Repository $cache) {}

    /**
     * Makes this the search of the person there.
     */
    public function begin(string $viewerId, FilesPlace $place, CodeSearchData $sought): void
    {
        $this->goOn($viewerId, $sought);

        $this->cache->put(self::latestOf($viewerId, $place), $sought->handle, self::SECONDS);
    }

    /**
     * Keeps what the search asks from here on.
     */
    public function goOn(string $viewerId, CodeSearchData $sought): void
    {
        $this->cache->put(self::soughtOf($viewerId, $sought->handle), $sought->toArray(), self::SECONDS);
    }

    /**
     * What the search asks, while it is still the one the person waits for.
     *
     * @param  string  $viewerId
     * @param  FilesPlace  $place
     * @param  string  $handle
     * @return Option<CodeSearchData>
     */
    public function wanted(string $viewerId, FilesPlace $place, string $handle): Option
    {
        if ($this->cache->get(self::latestOf($viewerId, $place)) !== $handle) {
            return new None();
        }

        return Option::fromValue($this->cache->get(self::soughtOf($viewerId, $handle)))
            ->map(CodeSearchData::from(...));
    }

    /**
     * Gives the search of the person there up.
     */
    public function cancel(string $viewerId, FilesPlace $place): void
    {
        $this->cache->forget(self::latestOf($viewerId, $place));
    }

    /**
     * The name under which the cache holds the search the person waits for.
     */
    private static function latestOf(string $viewerId, FilesPlace $place): string
    {
        return "code.search:{$viewerId}:{$place->key()}";
    }

    /**
     * The name under which the cache holds what a search asks.
     */
    private static function soughtOf(string $viewerId, string $handle): string
    {
        return "code.sought:{$viewerId}:{$handle}";
    }
}
