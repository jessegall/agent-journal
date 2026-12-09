<?php

declare(strict_types=1);

namespace Domain\Profiles;

use App\Access\Contracts\PolicyProvider;
use App\Access\Dtos\PolicyDefinition;
use App\Accounts\Models\Account;
use App\Agents\Enums\AccessType;
use App\Domains\Domain;
use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Enums\Icon;
use App\Mcp\Contracts\McpToolProvider;
use App\Records\Contracts\TypeProvider;
use App\Skills\Contracts\SkillProvider;
use Domain\Profiles\Data\GivenSkill;
use Domain\Profiles\Data\ProfileDraftData;
use Domain\Profiles\Data\ProfileLanguageData;
use Domain\Profiles\Data\ProfilePageTargetData;
use Domain\Profiles\Data\ProfileRunData;
use Domain\Profiles\Data\ProfileScriptData;
use Domain\Profiles\Data\ProfileSettingsData;
use Domain\Profiles\Data\ProfileSettingsEditorData;
use Domain\Profiles\Data\ProfileSkillChange;
use Domain\Profiles\Data\ProfileSkillList;
use Domain\Profiles\Enums\ProfileChangeType;
use Domain\Profiles\Enums\ProfileRunStatus;
use Domain\Profiles\Mcp\Tools\EditScriptDraftTool;
use Domain\Profiles\Mcp\Tools\ReadScriptDraftTool;
use Domain\Profiles\Mcp\Tools\RunScriptTestTool;
use Domain\Profiles\Mcp\Tools\SaveScriptRevisionTool;
use Domain\Profiles\Mcp\Tools\ValidateScriptDraftTool;
use Domain\Profiles\Policies\ProfilePolicy;
use Domain\Profiles\Support\Skills\ProfilesSkill;
use Domain\Profiles\Support\Skills\ScriptEditorSkill;
use Domain\Scripts\ScriptsDomain;

/** The reviewed profiles an owner can use to configure agents. */
final class ProfilesDomain extends Domain implements McpToolProvider, NavigationProvider, PolicyProvider, SkillProvider, TypeProvider
{
    public function description(): string
    {
        return 'Agent profiles and their revisions';
    }

    public function requires(): array
    {
        return [ScriptsDomain::class];
    }

    public function mcpTools(): array
    {
        return [
            ValidateScriptDraftTool::class,
            EditScriptDraftTool::class,
            ReadScriptDraftTool::class,
            RunScriptTestTool::class,
            SaveScriptRevisionTool::class,
        ];
    }

    public function mcpResources(): array
    {
        return [];
    }

    public function overviewContributions(): array
    {
        return [];
    }

    public function navigation(): array
    {
        return [
            NavigationItem::link('profiles', 'Profiles', 'accounts.profiles', Icon::Profiles, position: 50)
                ->visibleWhen(AccessType::Read, Account::class),
        ];
    }

    public function types(): array
    {
        return [
            GivenSkill::class,
            ProfileChangeType::class,
            ProfileDraftData::class,
            ProfileLanguageData::class,
            ProfilePageTargetData::class,
            ProfileRunData::class,
            ProfileSettingsData::class,
            ProfileSettingsEditorData::class,
            ProfileSkillChange::class,
            ProfileSkillList::class,
            ProfileScriptData::class,
            ProfileRunStatus::class,
        ];
    }

    public function skills(): array
    {
        return [
            ProfilesSkill::class,
            ScriptEditorSkill::class,
        ];
    }

    public function policies(): array
    {
        return [
            new PolicyDefinition(ProfilePolicy::class, [
                ...ProfilePolicy::EDITOR_ACCESSES,
                ...ProfilePolicy::OWNER_ACCESSES,
            ]),
        ];
    }
}
