<?php

declare(strict_types=1);

namespace Domain\Documents\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorDriverReader;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\WithoutArtifacts;
use App\Engine\Instructions\Contracts\InstructionFilter;
use Override;

/**
 * Keeps the skill on handing over a web page to the agents that cannot publish one themselves.
 */
final readonly class ArtifactSkillFilter implements InstructionFilter
{
    /**
     * The skill on handing over a web page.
     */
    private const string SKILL = 'artifacts';

    public function __construct(private ActorDriverReader $drivers) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function refusedKeys(Actor $actor): array
    {
        $needsSkill = $this->drivers->driverOf($actor)
            ->filter($this->runsWithoutArtifacts(...))
            ->isDefined();

        if ($needsSkill) {
            return [];
        }

        return [self::SKILL];
    }

    /**
     * Whether the driver cannot publish a page its provider publishes elsewhere.
     *
     * @param  class-string<Driver>  $driver
     * @return bool
     */
    private function runsWithoutArtifacts(string $driver): bool
    {
        return is_subclass_of($driver, WithoutArtifacts::class);
    }
}
