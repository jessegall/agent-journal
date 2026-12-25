<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use Illuminate\Contracts\Cache\Repository;

/**
 * Keeps how much the temporary files of agents take on the machine of each user, which no container of the journal can
 * see. The terminals there report it once an hour.
 */
final readonly class TemporarySizeCache
{
    /**
     * Where the bytes are kept, by the actor id of the user.
     */
    private const string KEY = 'terminals:temporary-bytes';

    /**
     * The seconds the last reports count.
     */
    private const int KEPT_SECONDS = 86400;

    public function __construct(private Repository $cache) {}

    /**
     * Records what the files on the machine of the user take now.
     */
    public function record(string $userActorId, int $bytes): void
    {
        $sizes = [
            ...$this->all(),
            $userActorId => $bytes,
        ];

        $this->cache->put(self::KEY, $sizes, self::KEPT_SECONDS);
    }

    /**
     * What the files take on the machine of each user, by the actor id of that user.
     *
     * @return array<string, int>
     */
    public function all(): array
    {
        return $this->cache->get(self::KEY, []);
    }
}
