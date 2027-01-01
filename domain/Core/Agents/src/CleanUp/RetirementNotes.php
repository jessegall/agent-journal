<?php

declare(strict_types=1);

namespace Domain\Core\Agents\CleanUp;

use Illuminate\Contracts\Cache\Repository;

/**
 * Keeps what the last retirement check found for agents that still need attention.
 */
final readonly class RetirementNotes
{
    private const int KEPT_SECONDS = 86_400;

    public function __construct(private Repository $cache) {}

    /**
     * The last known reason for each agent, by its id.
     *
     * @param  list<string>  $agentIds
     * @return array<string, string>
     */
    public function forAgents(array $agentIds): array
    {
        $keys = array_combine($agentIds, array_map(self::keyOf(...), $agentIds));
        $stored = $this->cache->many(array_values($keys));
        $notes = [];

        foreach ($keys as $agentId => $key) {
            $reason = $stored[$key];

            if (is_string($reason)) {
                $notes[$agentId] = $reason;
            }
        }

        return $notes;
    }

    /**
     * Replaces the previous findings for this batch.
     *
     * @param  list<string>  $agentIds
     * @param  array<string, string>  $notes
     */
    public function record(array $agentIds, array $notes): void
    {
        $previous = $this->forAgents($agentIds);

        $resolved = array_diff_key($previous, $notes);

        foreach (array_keys($resolved) as $agentId) {
            $this->cache->forget(self::keyOf($agentId));
        }

        $stored = [];

        foreach ($notes as $agentId => $reason) {
            $stored[self::keyOf($agentId)] = $reason;
        }

        if ($stored !== []) {
            $this->cache->putMany($stored, self::KEPT_SECONDS);
        }
    }

    /**
     * The cache key for the agent's last retirement finding.
     */
    private static function keyOf(string $agentId): string
    {
        return 'agents.retirement-note:'.$agentId;
    }
}
