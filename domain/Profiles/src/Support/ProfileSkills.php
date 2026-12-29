<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Profiles\Contracts\ProfileSkillReader;
use Domain\Profiles\Data\ProfileSkillsData;
use Domain\Profiles\Models\Profile;
use Domain\Skills\Contracts\AgentSkillSource;
use Domain\Skills\Contracts\SkillContract;
use Domain\Skills\Contracts\SkillsApi;
use Domain\Skills\SkillFilters;
use Domain\Skills\SkillsDomain;
use Override;

/**
 * The skills a profile has its agents read beside those every agent reads.
 */
#[RequiresOptionalDomain(SkillsDomain::class)]
final readonly class ProfileSkills implements AgentSkillSource, ProfileSkillReader
{
    /**
     * The skill a profile the journal ships names when its agents may start others.
     */
    private const string STARTING_AGENTS = 'subagents';

    /**
     * The most skills the page offers.
     */
    private const int LIMIT = 200;

    public function __construct(private SkillsApi $skills) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function skillIdsOf(string $actorId): array
    {
        return Profile::query()->forAgent($actorId)->option()
            ->map(fn (Profile $profile): array => $this->of($profile->id))
            ->getOrElse([]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(string $profileId): ProfileSkillsData
    {
        $chosen = $this->of($profileId);
        $skills = $this->skills->findMany(SkillFilters::all()->limit(self::LIMIT))->values();

        $choiceOf = static fn (SkillContract $skill): array => [
            'value' => $skill->id,
            'label' => $skill->name,
            'line' => $skill->description,
        ];

        $isChosen = static fn (SkillContract $skill): bool => in_array($skill->id, $chosen, true);
        $isForEveryone = static fn (SkillContract $skill): bool => $skill->isRequired;

        return ProfileSkillsData::from([
            'chosen' => $skills->filter($isChosen)->reject($isForEveryone)->map($choiceOf)->values()->all(),
            'available' => $skills->reject($isChosen)->reject($isForEveryone)->map($choiceOf)->values()->all(),
            'everyAgent' => $skills->filter($isForEveryone)->map($choiceOf)->values()->all(),
        ]);
    }

    /**
     * The ids of the skills of the profile: those chosen for it, and for a shipped one that may start agents the skill
     * that says how.
     *
     * @param  string  $profileId
     * @return list<string>
     */
    public function of(string $profileId): array
    {
        $profile = Profile::query()->findOrFail($profileId);

        if (! $profile->isShipped() || ! $profile->access->canStartAgents) {
            return $profile->skill_ids;
        }

        $starting = $this->skills->findMany(SkillFilters::shipped(self::STARTING_AGENTS))
            ->map(static fn (SkillContract $skill): string => $skill->id)
            ->values()
            ->all();

        return array_values(array_unique([...$profile->skill_ids, ...$starting]));
    }
}
