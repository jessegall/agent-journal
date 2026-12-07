<?php

declare(strict_types=1);

namespace Domain\Profiles;

use App\Domains\Domain;
use App\Access\Contracts\PolicyProvider;
use App\Access\Dtos\PolicyDefinition;
use App\Accounts\Models\Account;
use App\Agents\Enums\AccessType;
use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Enums\Icon;
use App\Mcp\Contracts\McpToolProvider;
use Domain\Profiles\Data\ProfileDraftData;
use Domain\Profiles\Data\ProfileLanguageData;
use Domain\Profiles\Data\ProfileRunData;
use Domain\Profiles\Data\ProfileScriptData;
use Domain\Profiles\Mcp\Tools\CheckScriptDraftTool;
use Domain\Profiles\Mcp\Tools\EditScriptDraftTool;
use Domain\Profiles\Mcp\Tools\ReadScriptDraftTool;
use Domain\Profiles\Mcp\Tools\RunScriptTestTool;
use Domain\Profiles\Mcp\Tools\SaveScriptRevisionTool;
use Domain\Profiles\Enums\ProfileRunStatus;
use App\Records\Contracts\TypeProvider;
use Domain\Profiles\Policies\ProfilePolicy;
use Domain\Scripts\ScriptsDomain;

/** The reviewed profiles an owner can use to configure agents. */
final class ProfilesDomain extends Domain implements McpToolProvider, NavigationProvider, PolicyProvider, TypeProvider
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
            CheckScriptDraftTool::class,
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
            ProfileDraftData::class,
            ProfileLanguageData::class,
            ProfileRunData::class,
            ProfileScriptData::class,
            ProfileRunStatus::class,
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
