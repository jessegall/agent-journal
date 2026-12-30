<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\Repository;

/**
 * The pages of new chats that wait for a chat from the viewer's own terminal, kept until they leave or their time ends.
 */
final readonly class WaitingChatPages
{
    /**
     * The most seconds a page counts as waiting.
     */
    public const int SECONDS_LIMIT = 3600;

    /**
     * What stands for the project of a page that waits for a new one.
     */
    public const string NEW_PROJECT = 'new';

    public function __construct(private Repository $cache) {}

    /**
     * Counts a page of the actor as waiting until the given time.
     */
    public function add(string $actorId, string $projectId, CarbonImmutable $until): void
    {
        $this->cache->put(self::keyOf($actorId, $projectId), true, $until->min(self::latestEnd()));
    }

    /**
     * Stops counting the actor's page that waits for the project.
     */
    public function remove(string $actorId, string $projectId): void
    {
        $this->cache->forget(self::keyOf($actorId, $projectId));
    }

    /**
     * Whether a page of the actor waits for the project.
     */
    public function has(string $actorId, string $projectId): bool
    {
        return $this->cache->has(self::keyOf($actorId, $projectId));
    }

    /**
     * The latest a page that starts to wait now is counted.
     */
    public static function latestEnd(): CarbonImmutable
    {
        return CarbonImmutable::now()->addSeconds(self::SECONDS_LIMIT);
    }

    /**
     * The key the waiting page is kept under.
     */
    private static function keyOf(string $actorId, string $projectId): string
    {
        return "chat.waiting-page.{$actorId}.{$projectId}";
    }
}
