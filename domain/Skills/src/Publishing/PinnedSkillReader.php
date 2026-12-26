<?php

declare(strict_types=1);

namespace Domain\Skills\Publishing;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Instructions\RefusedKeyReader;
use App\Engine\Publishing\Contracts\PublishedFileReader;
use App\Engine\Publishing\Data\PublishedFileData;
use Domain\Skills\Data\SkillReadingData;
use Domain\Skills\Journal\JournalSkill;
use Domain\Skills\Models\Skill;
use Domain\Skills\Resources\SkillResource;

/**
 * Reads the skills in the version of its files an agent has in use: the required ones it must read, and the body it was
 * given of each.
 */
final readonly class PinnedSkillReader
{
    public function __construct(
        private PublishedFileReader $files,
        private JournalSkill $journal,
        private RefusedKeyReader $refusedKeys,
        private ActorResolver $actors,
    ) {}

    /**
     * The ids of the required skills in the agent's version in use, and of those the journal ships; every required skill when it has none in use.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function requiredSkillIdsOf(string $actorId): array
    {
        $leftOut = $this->leftOutKeysOf($actorId);

        $required = Skill::offeredQuery()->readable()->required()->oldestNumberFirst()->get()
            ->reject(static fn (Skill $skill): bool => in_array($skill->shipped_key, $leftOut, true))
            ->values()
            ->all();

        $snapshot = $this->files->snapshotInUse($actorId);

        if ($snapshot->isEmpty()) {
            return array_map(self::idOf(...), $required);
        }

        return $this->publishedIdsOf($snapshot->get(), $required);
    }

    /**
     * The skills the journal ships that the agent does not have to read: those its profile or its rights leave out, and
     * the one on the journal for an agent that has that text in its own instructions file.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    private function leftOutKeysOf(string $actorId): array
    {
        $refused = $this->refusedKeys->refusedKeysFor($this->actors->actorOf($actorId));

        if ($this->journal->isRequiredOf($actorId)) {
            return $refused;
        }

        return [...$refused, JournalSkill::KEY];
    }

    /**
     * The skill as the agent reads it: with the body its version in use holds, or its body now when the version holds
     * none. A skill the journal ships always reads as it is now, as it belongs to the tools of this version.
     */
    public function readingOf(string $actorId, SkillResource $skill): SkillReadingData
    {
        if ($skill->shippedKey->isDefined()) {
            return SkillReadingData::of($skill, $this->journal->textFor($skill, $actorId)->getOrElse($skill->body));
        }

        $published = $this->files->read($actorId, SkillFileSource::pathForFolder($skill->folderName));
        $body = $published->map(SkillFileSource::bodyIn(...))->getOrElse($skill->body);

        return SkillReadingData::of($skill, $body);
    }

    /**
     * The ids of the skills the version's files hold, and of those the journal ships, which every agent reads at once.
     *
     * @param  list<PublishedFileData>  $files
     * @param  list<Skill>  $skills
     * @return list<string>
     */
    private function publishedIdsOf(array $files, array $skills): array
    {
        $destinations = array_flip(
            array_map(static fn (PublishedFileData $file): string => $file->destination, $files),
        );

        $publishedIds = [];

        foreach ($skills as $skill) {
            $isPublished = isset($destinations[SkillFileSource::pathOf($skill->asResource())->key()]);

            if ($isPublished || $skill->isShipped()) {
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
