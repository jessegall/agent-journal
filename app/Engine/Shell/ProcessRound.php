<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Domains\ModelQuery;
use App\Engine\Shell\Models\Process;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Database\Eloquent\Collection;

/**
 * Gives a round that looks at processes the ones after the last it looked at, so many of them never keep newer ones from
 * being seen; past the newest it starts over.
 */
final readonly class ProcessRound
{
    /**
     * How many processes one round looks at.
     */
    private const int ROUND_LIMIT = 200;

    public function __construct(private Repository $cache) {}

    /**
     * The next of the processes for the round with the name.
     *
     * @param  string  $name
     * @param  ModelQuery<Process>  $processes
     * @return Collection<int, Process>
     */
    public function next(string $name, ModelQuery $processes): Collection
    {
        $key = "{$name}:cursor";
        $after = (string) $this->cache->get($key, '');
        $found = $processes->inIdOrderAfter($after)->limit(self::ROUND_LIMIT)->get();
        $isLast = $found->count() < self::ROUND_LIMIT;

        $this->cache->forever($key, $isLast ? '' : (string) $found->last()?->id);

        return $found;
    }
}
