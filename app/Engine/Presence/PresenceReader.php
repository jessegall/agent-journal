<?php

declare(strict_types=1);

namespace App\Engine\Presence;

use App\Engine\Domains\PageMemory;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use App\Engine\Presence\Models\ActorPresence;
use Override;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads whether actors count as online, for pages that show it.
 */
#[Scoped]
final readonly class PresenceReader implements Contracts\PresenceReader
{
    public function __construct(private PageMemory $page) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isOnline(string $actorId): bool
    {
        return $this->onlineAmong([$actorId]) !== [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function onlineAmong(array $actorIds): array
    {
        $online = $this->page->rememberEach(self::class, $actorIds, self::readOnline(...));

        return array_keys($online);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function lastSignAt(string $actorId): Option
    {
        return ActorPresence::query()->forActor($actorId)->option()->map(
            static fn (ActorPresence $presence): CarbonImmutable => $presence->last_sign_at,
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function lastSignsAt(array $actorIds): array
    {
        $signs = [];

        foreach (ActorPresence::query()->forActorIds($actorIds)->get() as $presence) {
            $signs[$presence->actor_id] = $presence->last_sign_at;
        }

        return $signs;
    }

    /**
     * Those of the actors that are online, by their ids.
     *
     * @param  list<string>  $actorIds
     * @return array<string, string>
     */
    private static function readOnline(array $actorIds): array
    {
        return ActorPresence::query()->onlineActors($actorIds)->pluck('actor_id', 'actor_id')->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function onlineActorIds(): array
    {
        return ActorPresence::query()->online()->textsOf('actor_id');
    }
}
