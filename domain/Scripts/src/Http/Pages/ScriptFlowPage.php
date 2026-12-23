<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages;

use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Scripts\Http\Layouts\ScriptPanelPageLayout;
use Domain\Scripts\Http\Requests\ScriptFlowRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A script with the flow of its compiled working copy beside it.
 */
#[TypeScript]
#[PanelComponent('components/reader/ScriptFlowPanel')]
#[ChildScreen('flow', 'scripts.flow', 'scripts.pages.flow.label', Icon::Sequence, 15)]
#[PageRequest(ScriptFlowRequest::class)]
final class ScriptFlowPage extends ScriptPanelPageLayout {}
