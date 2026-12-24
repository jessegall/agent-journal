<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\Option;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Str;
use SensitiveParameter;

/**
 * Keeps the keys with which the journal's own Git reads a repository for an agent through the relay, each for a few
 * minutes and only by its digest.
 */
final readonly class FetchKeyStore
{
    private const int MINUTES = 3;

    private const int KEY_LENGTH = 64;

    public function __construct(private Repository $cache) {}

    /**
     * A new key that reads what the agent may read.
     */
    public function issueFor(string $actorId): string
    {
        $key = Str::random(self::KEY_LENGTH);

        $this->cache->put(self::entryOf($key), $actorId, now()->addMinutes(self::MINUTES));

        return $key;
    }

    /**
     * The id of the actor the key reads for, while it lasts.
     *
     * @param  string  $key
     * @return Option<string>
     */
    public function actorWith(#[SensitiveParameter] string $key): Option
    {
        return Option::fromValue($this->cache->get(self::entryOf($key)));
    }

    /**
     * The name of the key's entry, which does not give the key away.
     */
    private static function entryOf(#[SensitiveParameter] string $key): string
    {
        return 'integrations.fetch-key.'.hash('sha256', $key);
    }
}
