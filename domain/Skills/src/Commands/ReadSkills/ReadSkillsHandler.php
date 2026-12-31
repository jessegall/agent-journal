<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\ReadSkills;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Skills\Data\SkillReadingData;
use Domain\Skills\Models\Skill;
use Domain\Skills\Publishing\PinnedSkillReader;
use Domain\Skills\Support\ReadReasonReader;

#[Handles(ReadSkillsCommand::class)]
final readonly class ReadSkillsHandler extends CommandHandler
{
    public function __construct(
        private PinnedSkillReader $pinnedSkills,
        private AgentsApi $agents,
        private ReadReasonReader $reasons,
    ) {}

    /**
     * Opens each of the skills, in the order they were asked for.
     *
     * @param  list<Skill>  $skills
     * @param  Actor  $actor
     * @return list<SkillReadingData>
     */
    public function handle(array $skills, Actor $actor): array
    {
        return array_map($this->readingOf(?, $actor), $skills);
    }

    /**
     * The skill as the actor has it in use, linked to an agent and read by it. Only a text that could be given counts as
     * read.
     */
    private function readingOf(Skill $skill, Actor $actor): SkillReadingData
    {
        $reading = $this->pinnedSkills->readingOf($actor->actorId(), $skill->asResource())
            ->because($this->reasons->reasonOf($actor->actorId(), $skill->id));

        $this->agents->linkRecord(RecordReference::of($skill), $actor->actorId());

        $skill->read($actor);

        return $reading;
    }
}
