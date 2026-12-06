<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Agents\Models\AgentSession;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Skills\Data\HandedSkillsReport;
use App\Skills\Data\SkillStatus;
use App\Skills\Models\SkillGeneration;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\OptionResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The skill status of the sessions the actor of this request may see: the newest generation's report and what each
 * session was handed.
 *
 * @extends AbstractResolver<SkillStatus>
 */
#[Scoped]
final class SkillStatusResolver extends AbstractResolver
{
    /**
     * @param  AgentSessionResolver<Collection<int, AgentSession>> | AgentSessionResolver<AgentSession>  $sessionsResolver
     * @param  SkillGenerationResolver<Option<SkillGeneration>> & OptionResolver<SkillGeneration>  $latestGenerationResolver
     */
    private function __construct(
        private readonly AgentSessionResolver $sessionsResolver,
        #[Resolver(factory: SkillGenerationResolver::latest(...))]
        private readonly SkillGenerationResolver&OptionResolver $latestGenerationResolver,
    ) {}

    /**
     * The status of every session the actor may see.
     */
    public static function visible(): self
    {
        return self::construct(sessionsResolver: AgentSessionResolver::visible());
    }

    /**
     * The status of one session the actor may see; any other is refused.
     */
    public static function forSession(string $sessionId): self
    {
        return self::construct(sessionsResolver: AgentSessionResolver::oneVisible($sessionId));
    }

    protected function resolveValue(): SkillStatus
    {
        $latest = $this->latestGenerationResolver->resolve();
        $report = $latest->map(fn (SkillGeneration $generation) => $generation->report)->getOrElse(null);
        $handed = $this->sessions()->map(HandedSkillsReport::of(...))->values()->all();

        return SkillStatus::from(['generation' => $report, 'sessions' => $handed]);
    }

    /**
     * @return Collection<int, AgentSession>
     */
    private function sessions(): Collection
    {
        $sessions = $this->sessionsResolver->resolve();

        if ($sessions instanceof AgentSession) {
            return new Collection([$sessions]);
        }

        return $sessions;
    }
}
