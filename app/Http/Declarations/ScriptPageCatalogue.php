<?php

declare(strict_types=1);

namespace App\Http\Declarations;

use App\Accounts\Models\Account;
use App\Agents\Enums\AccessType;
use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Declarations\DomainClient;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Enums\Icon;
use App\Profiles\Data\Flows\FlowEdgeData;
use App\Profiles\Data\Flows\FlowGraphData;
use App\Profiles\Data\Flows\FlowNodeData;
use App\Profiles\Data\ProfileDraftData;
use App\Profiles\Data\ProfileLanguageData;
use App\Profiles\Data\ProfileRunData;
use App\Profiles\Data\ProfileScriptData;
use App\Profiles\Data\ScriptKeywordData;
use App\Profiles\Data\ScriptObjectData;
use App\Profiles\Enums\DiagnosticCode;
use App\Profiles\Enums\FlowNodeType;
use App\Profiles\Enums\KeywordCategory;
use App\Profiles\Enums\ProfileRunStatus;
use App\Profiles\Enums\ScriptEffect;
use App\Records\Contracts\TypeProvider;
use App\Scripts\Enums\StepStatus;
use App\Shell\Enums\SyntaxForm;

/**
 * The pages Core's Scripts declares, for the owner alone, under /scripts: the script editor of one profile.
 */
final class ScriptPageCatalogue implements NavigationProvider, TypeProvider
{
    public function navigation(): array
    {
        return [
            NavigationItem::link('library', 'Scripts', 'scripts.templates', Icon::File, position: 52)
                ->visibleWhen(AccessType::Read, Account::class),
        ];
    }

    /**
     * The data classes and enums these pages own, generated in the scripts module.
     */
    public function types(): array
    {
        return [
            FlowEdgeData::class,
            FlowGraphData::class,
            FlowNodeData::class,
            ProfileDraftData::class,
            ProfileLanguageData::class,
            ProfileRunData::class,
            ProfileScriptData::class,
            ScriptKeywordData::class,
            ScriptObjectData::class,
            DiagnosticCode::class,
            FlowNodeType::class,
            KeywordCategory::class,
            ProfileRunStatus::class,
            ScriptEffect::class,
            StepStatus::class,
            SyntaxForm::class,
        ];
    }

    /**
     * The script pages under their own key, scripts, as checked with the domains' declarations.
     */
    public function declarations(): DomainClient
    {
        return DomainClient::ofCore($this, 'Scripts', 'scripts');
    }
}
