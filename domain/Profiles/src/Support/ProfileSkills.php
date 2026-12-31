<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Engine\Options\None;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use Domain\Profiles\Contracts\ProfileSkillReader;
use Domain\Profiles\Data\ProfileSkillData;
use Domain\Profiles\Data\ProfileSkillsData;
use Domain\Profiles\Models\Profile;
use Domain\Skills\Contracts\AgentSkillSource;
use Domain\Skills\Contracts\SkillContract;
use Domain\Skills\Contracts\SkillsApi;
use Domain\Skills\SkillFilters;
use Domain\Skills\SkillsDomain;
use Illuminate\Support\Collection;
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

    public function __construct(private SkillsApi $skills, private AgentProfileReader $profiles) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function skillIdsOf(string $actorId): array
    {
        return $this->profiles->profileOf($actorId)
            ->map($this->idsOf(...))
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

        $selectedChoices = array_map(self::selectedChoiceOf(?, $selected), $chosen);

        $available = $skills
            ->reject(self::isAmong(?, $chosen))
            ->reject(self::isGivenByItself(?, $automatic, $originalIds))
            ->reject(self::isForEveryone(...));

        return ProfileSkillsData::from([
            'chosen' => $selectedChoices,
            'available' => $available->map(self::choiceOf(...))->values()->all(),
            'everyAgent' => $skills->filter(self::isForEveryone(...))->map(self::choiceOf(...))->values()->all(),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function shippedIdsOf(string $key): array
    {
        return $this->skills->findMany(SkillFilters::shipped($key))
            ->map(static fn (SkillContract $skill): string => $skill->id)
            ->values()
            ->all();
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
     * @param  Profile  $profile
     * @return list<string>
     */
    private function idsOf(Profile $profile): array
    {
        if (! $profile->isShipped() || ! $profile->access->canStartAgents) {
            return $profile->skill_ids;
        }

        $starting = $this->shippedIdsOf(self::STARTING_AGENTS);

        return array_values(array_unique([...$profile->skill_ids, ...$starting]));
    }

    /**
     * The skill as a choice.
     *
     * @param  SkillContract  $skill
     * @return ProfileSkillData
     */
    private static function choiceOf(SkillContract $skill): ProfileSkillData
    {
        return ProfileSkillData::from([
            'value' => $skill->id,
            'label' => $skill->name,
            'line' => $skill->description,
        ]);
    }

    /**
     * The choice of the chosen id, which says so when its skill is gone.
     *
     * @param  string  $id
     * @param  Collection<string, covariant SkillContract>  $selected
     * @return ProfileSkillData
     */
    private static function selectedChoiceOf(string $id, Collection $selected): ProfileSkillData
    {
        $gone = ProfileSkillData::from([
            'value' => $id,
            'label' => __('core.app_context.shell_menu.unavailable'),
            'line' => new None(),
        ]);

        return Option::given($selected->get($id))->map(self::choiceOf(...))->getOrElse($gone);
    }

    /**
     * Whether the skill is among the ids.
     *
     * @param  SkillContract  $skill
     * @param  array<array-key, string>  $ids
     * @return bool
     */
    private static function isAmong(SkillContract $skill, array $ids): bool
    {
        return in_array($skill->id, $ids, true);
    }

    /**
     * Whether the profile gets the skill by itself and did not have it chosen before.
     *
     * @param  SkillContract  $skill
     * @param  array<array-key, string>  $automatic
     * @param  array<array-key, string>  $originalIds
     * @return bool
     */
    private static function isGivenByItself(SkillContract $skill, array $automatic, array $originalIds): bool
    {
        return self::isAmong($skill, $automatic) && ! self::isAmong($skill, $originalIds);
    }

    /**
     * Whether every agent gets the skill.
     */
    private static function isForEveryone(SkillContract $skill): bool
    {
        return $skill->isRequired;
    }
}
