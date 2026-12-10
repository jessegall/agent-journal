<?php

declare(strict_types=1);

namespace Domain\Scripts;

use Domain\Scripts\Data\ScriptRunData;
use Domain\Scripts\Enums\ScriptRunStatus;
use App\Deprecated\Domains\Domain;
use App\Deprecated\Http\Navigation\Contracts\NavigationProvider;
use App\Deprecated\Http\Navigation\Declarations\NavigationItem;
use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Records\Contracts\TypeProvider;
use App\Deprecated\States\Engine\Enums\StepStatus;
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

/** The script language, its editor, and the execution and rehearsal of scripts. 
 * @deprecated
 */
final class ScriptsDomain extends Domain implements NavigationProvider, TypeProvider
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
            NavigationItem::link('library', 'Scripts', 'scripts.templates', Icon::File, position: 52),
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
            ScriptRunData::class,
            ScriptRunStatus::class,
            ScriptObjectData::class,
            StepStatus::class,
            SyntaxForm::class,
        ];
    }
}
