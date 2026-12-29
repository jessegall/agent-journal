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
    public function read(string $profileId, array $originalIds = []): ProfileSkillsData
    {
        $profile = Profile::query()->findOrFail($profileId);
        $chosen = $profile->skill_ids;
        $automatic = array_diff($this->idsOf($profile), $chosen);
        $skills = $this->skills->findMany(SkillFilters::all()->limit(self::LIMIT))->values();
        $original = $this->skills->findManyById($originalIds)->values();
        $skills = $skills->concat($original)->unique('id')->values();
        $selected = $this->skills->findManyById($chosen);

        $choiceOf = static fn (SkillContract $skill): array => [
            'value' => $skill->id,
            'label' => $skill->name,
            'line' => $skill->description,
        ];

        $isChosen = static fn (SkillContract $skill): bool => in_array($skill->id, $chosen, true);
        $isAutomatic = static fn (SkillContract $skill): bool => in_array($skill->id, $automatic, true)
            && ! in_array($skill->id, $originalIds, true);
        $isForEveryone = static fn (SkillContract $skill): bool => $skill->isRequired;

        $selectedChoices = array_map(
            static fn (string $id): array => $selected->has($id)
                ? $choiceOf($selected->get($id))
                : ['value' => $id, 'label' => __('core.app_context.shell_menu.unavailable'), 'line' => ''],
            $chosen,
        );

        $available = $skills->reject($isChosen)->reject($isAutomatic)->reject($isForEveryone);

        return ProfileSkillsData::from([
            'chosen' => $selectedChoices,
            'available' => $available->map($choiceOf)->values()->all(),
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

        return $this->idsOf($profile);
    }

    /**
     * The explicit and automatic skill ids of a profile.
     *
     * @return list<string>
     */
    private function idsOf(Profile $profile): array
    {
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
