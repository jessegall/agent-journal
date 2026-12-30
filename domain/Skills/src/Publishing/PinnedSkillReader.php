<?php

declare(strict_types=1);

namespace Domain\Skills\Publishing;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Instructions\RefusedKeyReader;
use App\Engine\Publishing\Contracts\PublishedFileReader;
use App\Engine\Publishing\Data\PublishedFileData;
use App\Engine\States\Contracts\CurrentWalk;
use Domain\Skills\Contracts\AgentSkillSource;
use Domain\Skills\Data\SkillReadingData;
use Domain\Skills\Journal\JournalSkill;
use Domain\Skills\Models\Skill;
use Domain\Skills\Resources\SkillResource;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads the skills in the version of its files an agent has in use: the required ones it must read, and the body it was
 * given of each.
 */
#[Scoped]
final readonly class PinnedSkillReader
{
    /**
     * What names a skill and its file; its texts are read only once the agent opens it.
     */
    private const array NAMING_COLUMNS = ['id', 'number', 'name', 'folder_name', 'shipped_key', 'changed_parts'];

    public function __construct(
        private PublishedFileReader $files,
        private JournalSkill $journalSkill,
        private RefusedKeyReader $refusedKeys,
        private ActorResolver $actors,
        private CurrentWalk $walk,
        private Journal $journal,
    ) {}

    /**
     * The ids of the skills the agent has to read.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function requiredSkillIdsOf(string $actorId): array
    {
        return array_map(self::idOf(...), $this->requiredSkillsOf($actorId));
    }

    /**
     * The required skills in the agent's version in use, and those the journal ships, each without its texts; every
     * required skill when it has none in use. The states of one walk read them once.
     *
     * @param  string  $actorId
     * @return list<Skill>
     */
    public function requiredSkillsOf(string $actorId): array
    {
        return $this->walk->remember("required-skills:{$actorId}", fn (): array => $this->readRequiredOf($actorId));
    }

    /**
     * The skills the agent has to read as they stand now, the oldest first.
     *
     * @param  string  $actorId
     * @return list<Skill>
     */
    private function readRequiredOf(string $actorId): array
    {
        $leftOut = $this->leftOutKeysOf($actorId);

        $required = Skill::offeredQuery()->readable()->required()->oldestNumberFirst()->get(self::NAMING_COLUMNS)
            ->reject(static fn (Skill $skill): bool => in_array($skill->shipped_key, $leftOut, true))
            ->values()
            ->all();

        $everyone = $this->files->snapshotInUse($actorId)
            ->map(self::publishedAmong(?, $required))
            ->getOrElse($required);

        return [...$everyone, ...$this->chosenFor($actorId, array_map(self::idOf(...), $everyone))];
    }

    /**
     * The skills other parts of the journal have the agent read, after those every agent reads.
     *
     * @param  string  $actorId
     * @param  list<string>  $required
     * @return list<Skill>
     */
    private function chosenFor(string $actorId, array $required): array
    {
        $ids = [];

        foreach ($this->journal->extensions()->implementing(AgentSkillSource::class)->make() as $source) {
            array_push($ids, ...$source->skillIdsOf($actorId));
        }

        $added = array_values(array_diff($ids, $required));

        if ($added === []) {
            return [];
        }

        $skills = Skill::offeredQuery()->readable()->whereKey($added)->oldestNumberFirst();

        return $skills->get(self::NAMING_COLUMNS)->values()->all();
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
        $actor = $this->actors->actorOf($actorId);
        $refused = $this->refusedKeys->refusedKeysFor($actor);

        if ($this->journalSkill->isRequiredOf($actor)) {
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
            $body = $this->journalSkill->textFor($skill, $actorId)->getOrElse($skill->body);

            return SkillReadingData::of($skill, $body);
        }

        $published = $this->files->read($actorId, SkillFileSource::pathForFolder($skill->folderName));
        $body = $published->map(SkillFileSource::bodyIn(...))->getOrElse($skill->body);

        return SkillReadingData::of($skill, $body);
    }

    /**
     * The skills the version's files hold, and those the journal ships that nobody changed, which every agent reads at once.
     *
     * @param  list<PublishedFileData>  $files
     * @param  list<Skill>  $skills
     * @return list<Skill>
     */
    private static function publishedAmong(array $files, array $skills): array
    {
        $destinations = array_flip(
            array_map(static fn (PublishedFileData $file): string => $file->destination, $files),
        );

        $published = [];

        foreach ($skills as $skill) {
            $isPublished = isset($destinations[SkillFileSource::pathForFolder($skill->folder_name)->key()]);

            if ($isPublished || $skill->isShipped() && $skill->changed_parts === []) {
                $published[] = $skill;
            }
        }

        return $published;
    }

    /**
     * The skill's id.
     */
    private static function idOf(Skill $skill): string
    {
        return $skill->id;
    }
}
