<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Pages;

use App\Enums\Icon;
use App\Http\Layouts\Concerns\ListsTextVersions;
use App\Http\Layouts\EditorPageLayout;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Skills\Http\Layouts\SkillPanelPageLayout;
use Domain\Skills\Http\Requests\SkillHistoryRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The versions of a skill beside its newest text.
 */
#[TypeScript]
#[PanelComponent('components/editor/VersionList', EditorPageLayout::class)]
#[ChildScreen('history', 'skills.history', 'core.editor.history', Icon::Clock, 10)]
#[PageRequest(SkillHistoryRequest::class)]
final class SkillHistoryPage extends SkillPanelPageLayout
{
    use ListsTextVersions;
}
