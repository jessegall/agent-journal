<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Layouts;

use App\Http\Screens\Attributes\ParentPage;
use Domain\Instructions\Http\Pages\InstructionShowPage;

/**
 * An instruction with one panel open beside it. Each panel is a child page of its own, which any domain may add.
 */
#[ParentPage(InstructionShowPage::class)]
abstract class InstructionPanelPageLayout extends InstructionEditorPageLayout {}
