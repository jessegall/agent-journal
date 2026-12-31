<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Utils\Contracts\SharedValues;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Scoped;

/**
 * Keeps which agents run behind the other programs of their machine, with all their hooks. Their waiters report it with
 * each request.
 */
#[Scoped]
final readonly class LowPriorityAgents
{
    private const string KEY = 'terminals:low-priority-agents';

    /**
     * The seconds a report counts, so an agent that ended or started again drops out soon.
     */
    private const int KEPT_SECONDS = 120;

    public function __construct(private SharedValues $values) {}

    /**
     * Records that the agent runs at a low priority now.
     */
    public function record(string $actorId): void
    {
        $now = CarbonImmutable::now()->getTimestamp();

        $this->values->change(
            self::KEY,
            self::KEPT_SECONDS,
            static fn (array $reports): array => array_replace(self::countedAt($now, $reports), [$actorId => $now]),
        );
    }

    /**
     * The agents that reported it lately.
     *
     * @return list<string>
     */
    public function actorIds(): array
    {
        $now = CarbonImmutable::now()->getTimestamp();

        return array_map(strval(...), array_keys(self::countedAt($now, $this->values->read(self::KEY))));
    }

    /**
     * The reports that still count.
     *
     * @param  int  $now
     * @param  array<string, int>  $reports
     * @return array<string, int>
     */
    private static function countedAt(int $now, array $reports): array
    {
        return array_filter($reports, static fn (int $at): bool => $at > $now - self::KEPT_SECONDS);
    }
}
