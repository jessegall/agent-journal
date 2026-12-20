<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages;

use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Scripts\Http\Layouts\ScriptPanelPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A script with the flow of its compiled working copy beside it.
 */
#[TypeScript]
#[PanelComponent('components/reader/ScriptFlowPanel')]
#[ChildScreen('flow', 'scripts.flow', 'scripts.pages.flow.label', Icon::Sequence, 15)]
final class ScriptFlowPage extends ScriptPanelPageLayout {}
