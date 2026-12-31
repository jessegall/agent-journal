<?php

declare(strict_types=1);

namespace Tests\Fixtures\ConfirmedActions;

use App\Engine\Actors\Contracts\CurrentActor;
use Illuminate\Contracts\Cache\Repository;

/**
 * Keeps which shelves were cleared and by whom, for the test to read.
 */
final readonly class ClearedShelves
{
    private const string KEY = 'cleared-shelves';

    public function __construct(private Repository $cache, private CurrentActor $current) {}

    /**
     * Notes that the current actor cleared the shelf.
     */
    public function add(string $shelf): void
    {
        $this->cache->put(self::KEY, [...$this->all(), "{$shelf} by {$this->current->actor()->actorId()}"]);
    }

    /**
     * Each shelf that was cleared, with who did it.
     *
     * @return list<string>
     */
    public function all(): array
    {
        return $this->cache->get(self::KEY, []);
    }
}
