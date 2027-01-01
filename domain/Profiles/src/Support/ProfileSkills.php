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
     * The most skills the page offers at once.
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
    public function read(
        string $profileId,
        array $originalIds = [],
        Option $words = new None(),
    ): ProfileSkillsData {
        $profile = Profile::query()->findOrFail($profileId);
        $chosen = $profile->skill_ids;
        $automatic = array_diff($this->idsOf($profile), $chosen);
        $selected = $this->skills->findManyById($chosen);
        $selectedChoices = array_map(self::selectedChoiceOf(?, $selected), $chosen);

        $givenByItself = array_values(array_diff($automatic, $originalIds));
        $addable = SkillFilters::all()->withoutRequired()->except([...$chosen, ...$givenByItself]);

        foreach ($words as $searched) {
            $addable = $addable->matching($searched);
        }

        $first = $this->skills->findMany($addable->limit(self::LIMIT));
        $available = $first->union($this->skills->findMany($addable->only($originalIds)))->values();
        $everyAgent = $this->skills->findMany(SkillFilters::required())->values();

        return ProfileSkillsData::from([
            'chosen' => $selectedChoices,
            'available' => $available->map(self::choiceOf(...))->all(),
            'everyAgent' => $everyAgent->map(self::choiceOf(...))->all(),
            'search' => $words,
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
}
