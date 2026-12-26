<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\ReadSkill;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Skills\Data\SkillReadingData;
use Domain\Skills\Models\Skill;
use Domain\Skills\Publishing\PinnedSkillReader;

#[Handles(ReadSkillCommand::class)]
final readonly class ReadSkillHandler extends CommandHandler
{
    public function __construct(private PinnedSkillReader $pinnedSkills, private AgentsApi $agents) {}

    /**
     * Gives the skill as the actor has it in use and links it to an agent. Only a text that could be given counts as read.
     */
    public function handle(Skill $skill, Actor $actor): SkillReadingData
    {
        $reading = $this->pinnedSkills->readingOf($actor->actorId(), $skill->asResource());

        $record = RecordReference::of($skill);

        $this->agents->linkRecord($record, $actor->actorId());

        $skill->read($actor);

        return $reading;
    }
}
