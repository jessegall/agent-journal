<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Profiles\ProfilesRequest;
use App\Http\View\Profiles\GivenSkill;
use App\Http\View\Profiles\ProfileSkills;
use App\Http\View\Skills\SkillRows;
use App\Profiles\Models\Profile;
use App\Skills\Enums\SkillAccess;
use App\Skills\Models\ProfileSkill;

/**
 * The skills the shown profile's agents get, Access unless set otherwise, and those set to No access, which Add a skill offers.
 *
 * @extends Resolver<ProfileSkills>
 */
final class ProfileSkillsResolver extends Resolver
{
    public function __construct(private readonly ProfilesRequest $request, private readonly SkillRows $skillRows) {}

    public function resolve(): ProfileSkills
    {
        $accesses = ProfileSkill::resolveAccessesOf(Profile::findByKey($this->request->targetProfileKey())->id);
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
}
