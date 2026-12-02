<?php

declare(strict_types=1);

namespace App\Http\View\Profiles;

use App\Http\Requests\Profiles\ProfilesRequest;
use App\Http\View\Skills\SkillRows;
use App\Models\Profiles\Profile;
use App\Models\Profiles\ProfileRevision;
use App\Models\Skills\ProfileSkill;
use App\Profiles\Data\ProfileKey;
use App\Sessions\Contracts\ProfileResolver;
use App\Sessions\Contracts\ProfileRules;
use App\Skills\Enums\SkillAccess;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Profiles page: the first hundred profiles, and the one its address names read beside them.
 */
#[TypeScript]
final class ProfilesPage extends Data
{
    private const int ROWS = 100;

    /**
     * @var list<ProfileRow>
     */
    #[DataCollectionOf(ProfileRow::class)]
    public readonly Lazy|array $profiles;

    public readonly Lazy|ProfileDetail|null $shown;

    public readonly Lazy|ProfileSkills $skills;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(ProfilesRequest::class)]
        public readonly ProfilesRequest $request,
        #[Hidden, FromContainer(ProfileResolver::class)]
        public readonly ProfileResolver $resolver,
        #[Hidden, FromContainer(ProfileRules::class)]
        public readonly ProfileRules $rules,
        #[Hidden, FromContainer(SkillRows::class)]
        public readonly SkillRows $skillRows,
    ) {
        $this->profiles = Lazy::closure(fn () => $this->resolveProfiles());
        $this->shown = Lazy::closure(fn () => $this->resolveShown());
        $this->skills = Lazy::when($this->request->isShowingOne(...), $this->resolveSkills(...));
    }

    // ----------[ Resolvers ]----------

    /**
     * @return list<ProfileRow>
     */
    private function resolveProfiles(): array
    {
        return array_map(ProfileRow::fromProfile(...), Profile::findListed(self::ROWS));
    }

    private function resolveShown(): ProfileDetail|null
    {
        if ($this->request->isShowingOne()) {
            return $this->detailOf($this->request->shownKey());
        }

        return null;
    }

    /**
     * The skills the profile's agents get, Access unless set otherwise, and those set to No access, which Add a skill
     * offers.
     */
    private function resolveSkills(): ProfileSkills
    {
        $accesses = ProfileSkill::resolveAccessesOf(Profile::findByKey($this->request->shownKey())->id);
        $given = [];
        $addable = [];

        foreach ($this->skillRows->all() as $row) {
            $access = $accesses[$row->key] ?? SkillAccess::Access;

            if ($access === SkillAccess::None) {
                $addable[] = $row;
            } else {
                $given[] = GivenSkill::from(['skill' => $row, 'access' => $access]);
            }
        }

        return ProfileSkills::from(['given' => $given, 'addable' => $addable]);
    }

    private function detailOf(ProfileKey $key): ProfileDetail
    {
        $profile = Profile::findByKey($key);

        if ($profile->isRetired()) {
            return ProfileDetail::retired($profile->key, $profile->label, $profile->description);
        }

        $snapshot = $this->resolver->snapshotFor($key);
        $script = ProfileRevision::findCurrentOf($profile)->script_source;

        return new ProfileDetail(
            key: $profile->key,
            label: $profile->label,
            description: $profile->description,
            isRetired: false,
            type: $snapshot->base->label,
            tier: $snapshot->preferredTier->label(),
            tierDescription: $snapshot->preferredTier->description(),
            preferredDriver: $snapshot->start->preferredDriver,
            instances: $snapshot->instances->label(),
            rules: $this->rules->of($key),
            script: $script->isEmpty() ? null : $script->text,
        );
    }
}
