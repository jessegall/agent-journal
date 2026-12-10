<?php

declare(strict_types=1);

namespace Domain\Profiles;

use App\Deprecated\Domains\Domain;
use App\Deprecated\Http\Navigation\Contracts\NavigationProvider;
use App\Deprecated\Http\Navigation\Declarations\NavigationItem;
use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Mcp\Contracts\McpToolProvider;
use App\Deprecated\Records\Contracts\TypeProvider;
use App\Deprecated\Skills\Contracts\SkillProvider;
use Domain\Profiles\Data\GivenSkill;
use Domain\Profiles\Data\ProfileDraftData;
use Domain\Profiles\Data\ProfileLanguageData;
use Domain\Profiles\Data\ProfilePageTargetData;
use Domain\Profiles\Data\ProfileScriptData;
use Domain\Profiles\Data\ProfileSettingsData;
use Domain\Profiles\Data\ProfileSettingsEditorData;
use Domain\Profiles\Data\ProfileSkillChange;
use Domain\Profiles\Data\ProfileSkillList;
use Domain\Profiles\Enums\ProfileChangeType;
use Domain\Profiles\Mcp\Tools\EditScriptDraftTool;
use Domain\Profiles\Mcp\Tools\ReadScriptDraftTool;
use Domain\Profiles\Mcp\Tools\RunScriptTestTool;
use Domain\Profiles\Mcp\Tools\SaveScriptRevisionTool;
use Domain\Profiles\Mcp\Tools\ValidateScriptDraftTool;
use Domain\Profiles\Support\Skills\ProfilesSkill;
use Domain\Profiles\Support\Skills\ScriptEditorSkill;
use Domain\Scripts\ScriptsDomain;

/** The reviewed profiles an owner can use to configure agents. 
 * @deprecated
 */
final class ProfilesDomain extends Domain implements McpToolProvider, NavigationProvider, SkillProvider, TypeProvider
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
            NavigationItem::link('profiles', 'Profiles', 'accounts.profiles', Icon::Profiles, position: 50),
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
            ProfileSettingsData::class,
            ProfileSettingsEditorData::class,
            ProfileSkillChange::class,
            ProfileSkillList::class,
            ProfileScriptData::class,
        ];
    }

    public function skills(): array
    {
        return [
            ProfilesSkill::class,
            ScriptEditorSkill::class,
        ];
    }
}
