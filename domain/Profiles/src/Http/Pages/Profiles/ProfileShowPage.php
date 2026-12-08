<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages\Profiles;

use App\Http\Attributes\ResolvedBy;
use App\Http\Pages\ListPage\Data\PageComponentData;
use Domain\Profiles\Data\ProfilePageTargetData;
use Domain\Profiles\Data\ProfileSettingsEditorData;
use Domain\Profiles\Data\ProfileSkillList;
use Domain\Profiles\Http\Layouts\Profiles\ProfilesPageLayout;
use Domain\Profiles\Http\Pages\Profiles\Resolvers\ProfilePageTargetDataResolver;
use Domain\Profiles\Http\Pages\Profiles\Resolvers\ProfileSettingsEditorDataResolver;
use Domain\Profiles\Http\Pages\Profiles\Resolvers\ProfileSkillsDataResolver;
use Domain\Profiles\Http\Requests\ProfilesRequest;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One profile beside the Profiles list, at its own address: what it runs on, its skills and rules, and its settings
 * editor for whoever may edit profiles.
 */
#[TypeScript]
final class ProfileShowPage extends ProfilesPageLayout
{
    public const string ROUTE = 'accounts.profile';

    /**
     * @var array<string, string>
     */
    #[Computed]
    #[LiteralTypeScriptType('Record<string, string>')]
    public ClosureLazy|array $texts {
        get => Lazy::closure($this->pageTexts(...));
    }

    #[ResolvedBy(ProfilePageTargetDataResolver::class)]
    public ClosureLazy|ProfilePageTargetData $target;

    #[Hidden, FromContainer(ProfilesRequest::class)]
    public ProfilesRequest $request;

    #[ResolvedBy(ProfileSkillsDataResolver::class)]
    public ClosureLazy|ProfileSkillList|Optional $skills;

    #[ResolvedBy(ProfileSettingsEditorDataResolver::class)]
    public ClosureLazy|ProfileSettingsEditorData|Optional $editor;

    protected function slotComponent(): PageComponentData
    {
        return new PageComponentData('profiles', 'pages/profiles/partials/ProfileReader');
    }

    protected function selectedKey(): string
    {
        return (string) $this->request->targetProfileKey();
    }

    /**
     * @return array<string, string>
     */
    private function pageTexts(): array
    {
        return [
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
}
