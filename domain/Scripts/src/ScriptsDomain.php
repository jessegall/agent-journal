<?php

declare(strict_types=1);

namespace Domain\Scripts;

use App\Access\Contracts\PolicyProvider;
use App\Access\Dtos\PolicyDefinition;
use App\Accounts\Models\Account;
use App\Agents\Enums\AccessType;
use App\Domains\Domain;
use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Enums\Icon;
use App\Records\Contracts\TypeProvider;
use App\States\Engine\Enums\StepStatus;
use Domain\Scripts\Data\Flows\FlowEdgeData;
use Domain\Scripts\Data\Flows\FlowGraphData;
use Domain\Scripts\Data\Flows\FlowNodeData;
use Domain\Scripts\Data\ScriptDiagnostic;
use Domain\Scripts\Data\ScriptKeywordData;
use Domain\Scripts\Data\ScriptObjectData;
use Domain\Scripts\Enums\CommandFolder;
use Domain\Scripts\Enums\DiagnosticCode;
use Domain\Scripts\Enums\FlowNodeType;
use Domain\Scripts\Enums\KeywordCategory;
use Domain\Scripts\Enums\ScriptEffect;
use Domain\Scripts\Enums\SyntaxForm;
use Domain\Scripts\Policies\ScriptTemplatePolicy;

/** The script language, its editor, and the execution and rehearsal of scripts. */
final class ScriptsDomain extends Domain implements NavigationProvider, PolicyProvider, TypeProvider
{
    public function description(): string
    {
        return 'Scripts that respond to journal events and driver hooks';
    }

    public function requires(): array
    {
        return [];
    }

    public function navigation(): array
    {
        return [
            NavigationItem::link('library', 'Scripts', 'scripts.templates', Icon::File, position: 52)
                ->visibleWhen(AccessType::View, Account::class),
        ];
    }

    public function policies(): array
    {
        return [
            new PolicyDefinition(
                ScriptTemplatePolicy::class,
                [AccessType::Create, AccessType::Update, AccessType::Delete],
            ),
        ];
    }

    public function types(): array
    {
        return [
            CommandFolder::class,
            DiagnosticCode::class,
            FlowEdgeData::class,
            FlowGraphData::class,
            FlowNodeData::class,
            FlowNodeType::class,
            KeywordCategory::class,
            ScriptDiagnostic::class,
            ScriptEffect::class,
            ScriptKeywordData::class,
            ScriptObjectData::class,
            StepStatus::class,
            SyntaxForm::class,
        ];
    }
}
