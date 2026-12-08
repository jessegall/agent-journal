<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages\Profiles\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\View\Skills\SkillItemBuilder;
use App\Skills\Enums\SkillAccess;
use Domain\Profiles\Data\GivenSkill;
use Domain\Profiles\Data\ProfileSkillList;
use Domain\Profiles\Http\Requests\ProfilesRequest;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resolvers\KeyedProfileResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The skills the shown profile's agents get, Access unless set otherwise, and those set to No access, which Add a skill offers.
 *
 * @extends PageDataResolver<ProfileSkillList>
 */
#[Scoped]
final class ProfileSkillsDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly ProfilesRequest $request,
        private readonly SkillItemBuilder $skillItems,
    ) {}

    protected function resolveValue(): ProfileSkillList
    {
        $key = $this->request->targetProfileKey()->start;
        $profile = KeyedProfileResolver::withKey($key)->resolve();
        $accesses = $profile->skillAccessByKey();
        $given = [];
        $addable = [];

        foreach ($this->skillItems->all() as $item) {
            $access = $accesses[$item->key] ?? SkillAccess::Access;

            if ($access === SkillAccess::None) {
                $addable[] = $item;
            } else {
                $given[] = GivenSkill::from(['skill' => $item, 'access' => $access]);
            }
        }

        return ProfileSkillList::from(['given' => $given, 'addable' => $addable]);
    }
}
