<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Layouts;

use App\Http\Screens\Attributes\ParentPage;
use Domain\Skills\Http\Pages\SkillShowPage;

/**
 * A skill with one panel open beside it. Each panel is a child page of its own, which any domain may add.
 */
#[ParentPage(SkillShowPage::class)]
abstract class SkillPanelPageLayout extends SkillEditorPageLayout {}
