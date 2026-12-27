<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Pages;

use App\Http\Layouts\Concerns\ListsTextVersions;
use App\Http\Layouts\Concerns\ShowsTextVersion;
use App\Http\Layouts\EditorPageLayout;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use App\Http\Screens\Attributes\SharedTab;
use Domain\Skills\Http\Layouts\SkillPanelPageLayout;
use Domain\Skills\Http\Requests\SkillRevisionRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An earlier version of a skill, read in the place of its newest text, with the history beside it.
 */
#[TypeScript]
#[SharedTab(SkillHistoryPage::class)]
#[ChildAddress('revisions/{revision}', 'skills.revision')]
#[PanelComponent('components/editor/VersionList', EditorPageLayout::class)]
#[PageRequest(SkillRevisionRequest::class)]
final class SkillRevisionPage extends SkillPanelPageLayout
{
    use ListsTextVersions;
    use ShowsTextVersion;
}
