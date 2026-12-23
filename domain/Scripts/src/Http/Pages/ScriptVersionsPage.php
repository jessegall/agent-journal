<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages;

use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Scripts\Data\ScriptVersionsPanelData;
use Domain\Scripts\Events\ScriptEvent;
use Domain\Scripts\Http\Layouts\ScriptPanelPageLayout;
use Domain\Scripts\Http\Requests\ScriptVersionsRequest;
use Domain\Scripts\Http\Resolvers\ScriptVersionsPanelDataResolver;
use Inertia\LiveProp;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A script with its versions beside it, each to read and to turn back to.
 */
#[TypeScript]
#[PanelComponent('components/reader/ScriptVersionsPanel')]
#[ChildScreen('versions', 'scripts.versions', 'scripts.pages.versions.label', Icon::Clock, 40)]
#[PageRequest(ScriptVersionsRequest::class)]
final class ScriptVersionsPage extends ScriptPanelPageLayout
{
    /**
     * @var LiveProp|ScriptVersionsPanelData
     */
    #[DataResolver(ScriptVersionsPanelDataResolver::class, reloadSignals: [ScriptEvent::class])]
    public LiveProp|ScriptVersionsPanelData $versions;
}
