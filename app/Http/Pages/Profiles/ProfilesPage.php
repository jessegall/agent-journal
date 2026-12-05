<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles;

use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Data\ListPageItemData;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use App\Http\Pages\ListPage\ListPage;
use App\Http\Pages\Profiles\Resolvers\ProfileDetailResolver;
use App\Http\Pages\Profiles\Resolvers\ProfileSettingsEditorResolver;
use App\Http\Pages\Profiles\Resolvers\ProfileSkillsResolver;
use App\Http\View\Profiles\ProfileDetail;
use App\Http\View\Profiles\ProfileSkills;
use App\Profiles\Data\ProfileSettingsEditorData;
use App\Profiles\Models\Profile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Profiles page: every profile, each a kind of subagent, and the one the address names read beside them.
 *
 * @extends ListPage<Profile>
 */
#[TypeScript]
final class ProfilesPage extends ListPage
{
    public const string COMPONENT = 'profiles/Index';

    /**
     * @var array<string, string>
     */
    #[Computed]
    #[LiteralTypeScriptType('Record<string, string>')]
    public array $texts {
        get => [
            'edit' => 'Edit profile',
            'editScript' => 'Edit script',
            'cancel' => 'Cancel',
            'changed' => 'changed',
            'profile' => 'Profile',
            'name' => 'Name',
            'nameHint' => 'What users and agents see.',
            'description' => 'Description',
            'descriptionHint' => 'One line on the list of profiles.',
            'key' => 'Key',
            'keyHint' => 'The name an agent gives to start one of this profile.',
            'type' => 'Type',
            'typeHint' => 'The kind of agent it is.',
            'work' => 'Work it does',
            'workHint' => 'A start runs the model of this tier.',
            'startsWith' => 'Starts with',
            'preferredDriver' => 'Preferred driver',
            'driverHint' => 'The driver a start chooses first. You can still choose another.',
            'model' => 'Model',
            'modelHint' => 'Used unless a start names another.',
            'effort' => 'Effort',
            'effortHint' => 'How long it thinks before it answers.',
            'inherit' => 'Inherit',
            'removedChoice' => 'The driver no longer offers this choice.',
            'noPreferredDriver' => 'No preference',
            'chooseSkill' => 'Add a skill',
            'grants' => 'What it may do',
            'grantsHint' => 'Only actions its base allows are listed.',
            'grantCount' => ':enabled of :total on',
            'fromBase' => 'From its base',
            'skills' => 'Skills',
            'removeSkill' => 'Remove access',
            'access' => 'Access',
            'mandatory' => 'Mandatory',
            'none' => 'No access',
            'skillsHint' => 'Mandatory skills are read before a start. Other skills with access load as needed.',
            'alwaysOn' => 'Every profile reads this skill.',
            'rules' => 'Rules it works under',
            'rulesUnavailable' => 'Rules not available',
            'noRules' => 'No rules',
            'scripts' => 'Scripts',
            'noScript' => 'No script yet.',
            'retired' => 'This profile is retired.',
            'saveDraft' => 'Save draft',
            'apply' => 'Apply as revision :revision',
            'applying' => 'Applying…',
            'revision' => 'Revision :revision',
            'builtInRevision' => 'Built in · revision :revision',
            'editRevision' => 'Revision :revision · Save draft keeps changes. Apply makes them active.',
            'staged' => 'A settings draft is waiting',
            'stagedDetail' => 'Based on revision :revision. Agents keep the active settings until you apply the draft.',
            'conflict' => 'A newer revision became active',
            'conflictDetail' => 'Your changes are still here. Review them against the active revision before applying.',
            'reload' => 'Reload revision :revision',
            'notApplied' => 'Not applied',
            'builtIn' => 'Script editor is a built-in profile',
            'builtInDetail' => 'You can edit its name, description and defaults. Its grants and skills are fixed here.',
            'invalid' => 'Fix the highlighted choices to apply the draft.',
            'refused' => 'The settings could not be changed.',
            'uncertain' => 'The journal did not answer. Your changes are still here.',
            'applied' => 'Applied as revision :revision. New agents start with it; running ones keep theirs.',
        ];
    }

    public function __construct(
        #[Resolver(ProfileDetailResolver::class)]
        public readonly ProfileDetail|Optional $shown,
        #[Resolver(ProfileSkillsResolver::class)]
        public readonly ProfileSkills|Optional $skills,
        #[Resolver(ProfileSettingsEditorResolver::class)]
        public readonly ProfileSettingsEditorData|Optional $editor,
    ) {}

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        return 'Profiles';
    }

    protected function query(): Builder
    {
        return Profile::query()->listed()->inKeyOrder();
    }

    protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(
            Icon::Profiles,
            'No profiles yet',
            'A profile is a kind of subagent: the driver it runs, its models, its rules and whom it answers to.',
        );
    }

    protected function startNotice(): PageNoticeData
    {
        return new PageNoticeData(
            Icon::Profiles,
            'Profiles',
            'A profile is a kind of agent: what it runs on, its skills and its rules. Choose one to read it.',
        );
    }

    protected function selectedKey(): string|null
    {
        if ($this->shown instanceof ProfileDetail) {
            return $this->shown->key;
        }

        return null;
    }

    protected function rowsOf(Collection $items): array
    {
        return array_values($items->map($this->rowOf(...))->all());
    }

    private function rowOf(Profile $profile): ListPageItemData
    {
        $resource = $profile->asResource();
        $href = route('accounts.profile', ['profile' => $resource->key], false);

        return new ListPageItemData($resource->key, $resource->label, $resource->description, $href);
    }
}
