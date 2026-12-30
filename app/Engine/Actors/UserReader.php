<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Domains\PageMemory;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Models\User;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Cache\Repository;
use Override;

/**
 * The users as the journal stores them.
 */
#[Scoped]
final readonly class UserReader implements Contracts\UserReader
{
    private const string IDS_KEY = 'users:ids';

    /**
     * How long the ids are kept at most, in seconds.
     */
    private const int KEPT_SECONDS = 3600;

    public function __construct(private Repository $cache, private PageMemory $page) {}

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
    public function among(array $actorIds, Option $limit = new None()): array
    {
        foreach ($limit as $most) {
            return User::query()->whereKey($actorIds)->orderBy('id')->limit($most)->get()->values()->all();
        }

        return array_values($this->page->rememberEach(self::class, $actorIds, self::readUsers(...)));
    }

    /**
     * The users among the actors, by their ids.
     *
     * @param  list<string>  $actorIds
     * @return array<string, User>
     */
    private static function readUsers(array $actorIds): array
    {
        return User::query()->findMany($actorIds)->keyBy('id')->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function ids(): array
    {
        // Kept in the shared cache alone: a program that never ends would miss a user another program adds.
        return $this->cache->remember(self::IDS_KEY, self::KEPT_SECONDS, self::storedIds(...));
    }

    /**
     * Has the ids read again, after a user came or went.
     */
    public function forgetIds(): void
    {
        $this->cache->forget(self::IDS_KEY);
    }

    /**
     * The ids of the users as they are stored.
     *
     * @return list<string>
     */
    private static function storedIds(): array
    {
        return User::query()->pluck('id')->values()->all();
    }
}
