<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Models\User;
use Illuminate\Cache\CacheManager;
use Override;

/**
 * The users as the journal stores them.
 */
final readonly class UserReader implements Contracts\UserReader
{
    private const string IDS_KEY = 'users:ids';

    /**
     * How long the ids are kept at most, in seconds.
     */
    private const int KEPT_SECONDS = 3600;

    public function __construct(private CacheManager $cache) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function all(): array
    {
        return User::query()->orderBy('name')->orderBy('id')->get()->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function among(array $actorIds): array
    {
        return User::query()->findMany($actorIds)->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function ids(): array
    {
        $read = static fn (): array => User::query()->pluck('id')->values()->all();

        return $this->cache->memo()->remember(self::IDS_KEY, self::KEPT_SECONDS, $read);
    }

    /**
     * Has the ids read again, after a user came or went.
     */
    public function forgetIds(): void
    {
        $this->cache->memo()->forget(self::IDS_KEY);
    }
}
