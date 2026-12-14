<?php

declare(strict_types=1);

namespace Domain\Skills\Publishing;

use App\Engine\Publishing\PublishedFileReader;
use Domain\Skills\Models\Skill;

/**
 * Reads the skills in the version of its files an agent has in use: the required ones it must read, and the body it was
 * given of each.
 */
final readonly class PinnedSkillReader
{
    public function __construct(private PublishedFileReader $files) {}

    /**
     * The ids of the required skills in the agent's version in use; every required skill when it has none in use.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function requiredSkillIdsOf(string $actorId): array
    {
        $required = Skill::query()->required()->oldestNumberFirst()->get()->values()->all();

        if (! $this->files->hasVersionInUse($actorId)) {
            return array_map(self::idOf(...), $required);
        }

        return $this->publishedIdsOf($actorId, $required);
    }

    /**
     * The body of the skill as the agent's version in use holds it; its body now when the version holds none.
     */
    public function bodyOf(string $actorId, Skill $skill): string
    {
        $published = $this->files->read($actorId, SkillFileSource::pathOf($skill));

        return $published->map(SkillFileSource::bodyIn(...))->getOrElse($skill->body);
    }

    /**
     * The ids of the skills the agent's version in use holds.
     *
     * @param  string  $actorId
     * @param  list<Skill>  $skills
     * @return list<string>
     */
    private function publishedIdsOf(string $actorId, array $skills): array
    {
        $publishedIds = [];

        foreach ($skills as $skill) {
            $isPublished = $this->files->read($actorId, SkillFileSource::pathOf($skill))->isDefined();

            if ($isPublished) {
                $publishedIds[] = $skill->id;
            }
        }

        return $publishedIds;
    }

    /**
     * The skill's id.
     */
    private static function idOf(Skill $skill): string
    {
        return $skill->id;
    }
}
