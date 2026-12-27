<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Pages;

use App\Http\Layouts\Concerns\ListsTextVersions;
use App\Http\Layouts\Concerns\ShowsTextVersion;
use App\Http\Layouts\EditorPageLayout;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use App\Http\Screens\Attributes\SharedTab;
use Domain\Instructions\Http\Layouts\InstructionPanelPageLayout;
use Domain\Instructions\Http\Requests\InstructionRevisionRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An earlier version of an instruction, read in the place of its newest text, with the history beside it.
 */
#[TypeScript]
#[SharedTab(InstructionHistoryPage::class)]
#[ChildAddress('revisions/{revision}', 'instructions.revision')]
#[PanelComponent('components/editor/VersionList', EditorPageLayout::class)]
#[PageRequest(InstructionRevisionRequest::class)]
final class InstructionRevisionPage extends InstructionPanelPageLayout
{
    use ListsTextVersions;
    use ShowsTextVersion;
}
