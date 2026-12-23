<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages;

use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use App\Http\Screens\Attributes\Route;
use Domain\Scripts\Http\Layouts\ScriptPanelPageLayout;
use Domain\Scripts\Http\Requests\ScriptShowRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A script with the check of its working copy beside it: its problems, when it has any. It is the page the address of the
 * script alone opens.
 */
#[TypeScript]
#[Route('/scripts/{script}', 'scripts.show')]
#[PanelComponent('components/reader/ScriptCompilationPanel')]
#[ChildScreen('check', 'scripts.show', 'scripts.pages.compilation.label', Icon::Todos, 10)]
#[PageRequest(ScriptShowRequest::class)]
final class ScriptCompilationPage extends ScriptPanelPageLayout {}
