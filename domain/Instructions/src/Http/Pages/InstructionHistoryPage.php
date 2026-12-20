<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Pages;

use App\Enums\Icon;
use App\Http\Layouts\Concerns\HasTextVersions;
use App\Http\Layouts\EditorPageLayout;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Instructions\Http\Layouts\InstructionPanelPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The versions of an instruction beside its newest text.
 */
#[TypeScript]
#[PanelComponent('components/editor/VersionList', EditorPageLayout::class)]
#[ChildScreen('history', 'instructions.history', 'core.editor.history', Icon::Clock, 10)]
final class InstructionHistoryPage extends InstructionPanelPageLayout
{
    use HasTextVersions;
}
