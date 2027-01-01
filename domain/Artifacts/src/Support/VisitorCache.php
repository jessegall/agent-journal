<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use Domain\Artifacts\Models\ArtifactVisitor;
use Illuminate\Cache\CacheManager;
use Illuminate\Container\Attributes\Scoped;

/**
 * Keeps whether a visitor of a public link ever wrote here, so a journal without one pays nothing for each message.
 */
#[Scoped]
#[ReadsWholeTable('it asks only whether there is any visitor, and stops at the first', ['artifact_visitors'])]
final readonly class VisitorCache
{
    /**
     * Counts the new visitors. An answer is kept under the count it was read at, so one read before a change never
     * counts after it.
     */
    private const string CHANGES_KEY = 'artifact-visitors:changes';

    /**
     * How long an answer is kept at most, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 600;

    public function __construct(private CacheManager $cache) {}

    /**
     * Whether any visitor ever wrote.
     */
    public function hasVisitors(): bool
    {
        $cache = $this->cache->memo();
        $changes = (int) $cache->get(self::CHANGES_KEY, fn (): int => $this->initializeChanges());

        return $cache->remember(
            "artifact-visitors:{$changes}",
            self::KEPT_SECONDS_LIMIT,
            static fn (): bool => ArtifactVisitor::query()->exists(),
        );
    }

    /**
     * Forgets the answer after a visitor was made.
     */
    public function forget(): void
    {
        $this->cache->memo()->increment(self::CHANGES_KEY);
    }

    /**
     * Keeps the initial count without overwriting a visitor change that arrived at the same time.
     */
    private function initializeChanges(): int
    {
        return (int) $this->cache->memo()->increment(self::CHANGES_KEY, 0);
    }
}
