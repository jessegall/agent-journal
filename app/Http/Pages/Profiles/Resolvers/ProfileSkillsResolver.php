<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Profiles\ProfilesRequest;
use App\Http\View\Profiles\GivenSkill;
use App\Http\View\Profiles\ProfileSkillList;
use App\Http\View\Skills\SkillItemBuilder;
use App\Profiles\Models\Profile;
use App\Resolvers\Profiles\ProfileResolver;
use App\Resolvers\Skills\ProfileSkillResolver;
use App\Skills\Enums\SkillAccess;
use Illuminate\Container\Attributes\Scoped;

/**
 * The skills the shown profile's agents get, Access unless set otherwise, and those set to No access, which Add a skill offers.
 *
 * @extends PageDataResolver<ProfileSkillList>
 */
#[Scoped]
final class ProfileSkillsResolver extends PageDataResolver
{
    public function __construct(
        private readonly ProfilesRequest $request,
        private readonly SkillItemBuilder $skillItems,
    ) {}

    protected function resolveValue(): ProfileSkillList
    {
        $accesses = ProfileSkillResolver::accessesFor(ProfileResolver::byKey($this->request->targetProfileKey())->one()->resolve()->id)->resolve();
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
