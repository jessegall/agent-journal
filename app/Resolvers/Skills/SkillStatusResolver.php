<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Agents\Models\AgentSession;
use App\Skills\Data\HandedSkillsReport;
use App\Skills\Data\SkillStatus;
use App\Skills\Models\SkillGeneration;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * The skill status of some sessions: the newest generation's report and what each session was handed.
 *
 * @extends AbstractResolver<SkillStatus>
 */
#[Scoped]
final class SkillStatusResolver extends AbstractResolver
{
    /**
     * @param  Collection<int, AgentSession>  $sessions
     */
    private function __construct(private readonly Collection $sessions) {}

    /**
     * @param  Collection<int, AgentSession>  $sessions
     */
    public static function forSessions(Collection $sessions): self
    {
        return self::construct(sessions: $sessions);
    }

    protected function resolveValue(): SkillStatus
    {
        $latest = SkillGenerationResolver::withScope($this->newestFirst(...))->optional()->resolve();
        $report = $latest->map(fn (SkillGeneration $generation) => $generation->report)->getOrElse(null);
        $handed = $this->sessions->map(fn (AgentSession $session) => HandedSkillsReport::of($session))->values()->all();

        return SkillStatus::from(['generation' => $report, 'sessions' => $handed]);
    }

    /**
     * @param  JournalBuilder<SkillGeneration>  $query
     */
    private function newestFirst(JournalBuilder $query): void
    {
        $query->newestFirst();
    }
}
