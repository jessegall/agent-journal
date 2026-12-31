<?php

declare(strict_types=1);

namespace Domain\Skills\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Skills\States\ReadSkillsState;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads why an agent is asked for a skill, while it has not read it yet.
 */
#[Scoped]
final readonly class ReadReasonReader
{
    public function __construct(private KnownFrameReader $frames) {}

    /**
     * Why the agent is asked for the skill; none when it is not, or nothing that happened asked.
     *
     * @param  string  $actorId
     * @param  string  $skillId
     * @return Option<string>
     */
    public function reasonOf(string $actorId, string $skillId): Option
    {
        foreach ($this->frames->heldBy(ReadSkillsState::class, [$actorId]) as $reading) {
            return $reading->reasonOf($skillId);
        }

        return new None();
    }
}
