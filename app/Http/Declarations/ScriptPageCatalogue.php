<?php

declare(strict_types=1);

namespace App\Http\Declarations;

use App\Http\Accounts\AccountOwnerCheck;
use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Declarations\DomainClient;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Enums\Icon;
use Domain\Scripts\Data\Flows\FlowEdgeData;
use Domain\Scripts\Data\Flows\FlowGraphData;
use Domain\Scripts\Data\Flows\FlowNodeData;
use App\Profiles\Data\ProfileDraftData;
use App\Profiles\Data\ProfileLanguageData;
use App\Profiles\Data\ProfileRunData;
use App\Profiles\Data\ProfileScriptData;
use Domain\Scripts\Data\ScriptKeywordData;
use Domain\Scripts\Data\ScriptObjectData;
use Domain\Scripts\Enums\DiagnosticCode;
use Domain\Scripts\Enums\FlowNodeType;
use Domain\Scripts\Enums\KeywordCategory;
use App\Profiles\Enums\ProfileRunStatus;
use Domain\Scripts\Enums\ScriptEffect;
use App\Records\Contracts\TypeProvider;
use App\States\Engine\Enums\StepStatus;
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
                ->visibleWhen(AccountOwnerCheck::class),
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
